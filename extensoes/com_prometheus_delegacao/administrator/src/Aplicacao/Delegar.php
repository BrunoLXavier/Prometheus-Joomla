<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * Delegar a condução ou a execução (RF-DEL-001 a 007, RN-34, RN-35, RN-37, RN-38): a Coordenação escolhe alguém da
 * fila da área (na execução, o Líder vem primeiro); carga cheia, fora da ordem da fila ou fila esgotada exige
 * justificativa, e o desvio fica gravado. A delegação fica pendente até a resposta; o designado vai para o fim da fila
 * agora (especificação, "designado ao fim da fila na delegação") e recebe o aviso por e-mail depois da gravação. A
 * sugestão de redirecionamento aberta se fecha. Na execução já aceita, a nova delegação troca o responsável quando for
 * aceita e só sai com o motivo da troca, gravado na delegação (RN-35, decisão 4C); nunca ao próprio responsável atual
 * (decisão 4B), que a sugestão pula: a troca para o sugerido pede só o motivo, sem a justificativa (decisão 7B).
 */
final class Delegar
{
    public function __construct(
        private readonly PortasDaDelegacao $portas,
        private readonly FilaDaArea $filas,
        private readonly RespostaDaDelegacao $respostas
    ) {
    }

    /**
     * @param   string  $tipo  Delegacao::TIPOS: a condução, enquanto a prospecção não se encerra, ou a execução, só na
     *                         Aceita com a passagem completa (o Líder sugerido primeiro, RN-35, decisão 4A).
     *
     * @return  int  A delegação.
     *
     * @throws  DelegacaoRecusada | \DomainException  Recusa da delegação ou da fila (traduzida).
     */
    public function executar(PedidoDeDelegacao $pedido, int $usuarioId, string $tipo = Delegacao::CONDUCAO): int
    {
        $prospeccao = ProspeccaoAberta::doTipo($this->portas->vizinhos->prospeccoes, $pedido->prospeccaoId, $tipo);
        $area       = $pedido->area !== '' ? $pedido->area : $prospeccao['area'];
        $motivo     = $tipo === Delegacao::EXECUCAO
            ? $this->motivoDaTroca($prospeccao['id'], $pedido->colaboradorId, $pedido->motivoDaTroca()) : null;

        if ($area === '') {
            throw new DelegacaoRecusada(DelegacaoRecusada::SEM_AREA, $tipo);
        }

        $fila      = $this->filas->de(
            $area,
            $tipo,
            $prospeccao['liderId'],
            $this->filas->responsavelAtual($prospeccao['id'], $tipo)
        );
        $escolhido = $fila->candidato($pedido->colaboradorId)
            ?? throw new DelegacaoRecusada(DelegacaoRecusada::FORA_DA_FILA, $tipo);
        $exige     = $fila->exigeJustificativa($escolhido);
        $linha     = [
            'prospeccao_id'  => $prospeccao['id'],
            'tipo'           => $tipo,
            'colaborador_id' => $escolhido->colaboradorId,
            'area'           => $area,
            'situacao'       => Delegacao::PENDENTE,
            'origem'         => Delegacao::DELEGADA,
            'sugerido_id'    => $fila->sugerido()?->colaboradorId,
            'carga'          => $escolhido->carga,
            'limite'         => $fila->limite,
            'justificativa'  => $exige ? Delegacao::texto($pedido->justificativa, DelegacaoRecusada::SEM_JUSTIFICATIVA)
                : null,
        ] + $fila->desvios($escolhido) + ($motivo === null ? [] : ['motivo_da_troca' => $motivo]);
        $id        = $this->gravar($linha, $usuarioId, $fila->foraDaFila !== $escolhido->colaboradorId);

        $this->portas->avisos->recebida($id);

        return $id;
    }

    /**
     * @param   array<string, mixed>  $linha    A delegação a gravar.
     * @param   bool                  $daFila   Se o escolhido está na fila (o Líder de fora dela não muda fila).
     *
     * @return  int  A delegação.
     */
    private function gravar(array $linha, int $usuarioId, bool $daFila): int
    {
        $id = 0;

        $this->portas->trilha->transacao->executar(function () use (&$id, $linha, $usuarioId, $daFila): void {
            $prospeccao = (int) $linha['prospeccao_id'];
            $tipo       = (string) $linha['tipo'];
            $this->fecharSugestao($prospeccao, $usuarioId, $tipo);

            if ($daFila) {
                // A fila se trava antes da inserção: duas delegações na mesma área não chegam a travar uma à outra.
                $this->portas->vizinhos->colaboradores->designar(
                    (int) $linha['colaborador_id'],
                    (string) $linha['area'],
                    $tipo
                );
            }

            // A passagem e o responsável perguntados de novo na transação: o contrato mudado no meio não deixa a
            // execução passar, e o aceite gravado no meio não deixa a troca sair sem o motivo.
            if ($tipo === Delegacao::EXECUCAO) {
                ProspeccaoAberta::conferirPassagem($this->portas->vizinhos->prospeccoes, $prospeccao);
                $this->motivoDaTroca(
                    $prospeccao,
                    (int) $linha['colaborador_id'],
                    (string) ($linha['motivo_da_troca'] ?? '')
                );
            }

            $id = $this->portas->delegacoes->inserir($linha + ['delegado_por' => $usuarioId]);

            if ($linha['justificativa'] === null) {
                $this->conferirCarga((int) $linha['colaborador_id'], (int) $linha['limite'], $tipo);
            }

            $this->portas->trilha->auditar($id, AcaoAuditada::CRIACAO, $usuarioId, [[], $linha]);
        });

        return $id;
    }

    /**
     * O motivo da troca, obrigatório só quando a prospecção já tem a execução aceita (RN-35, decisão 4C); a troca não
     * se faz ao próprio responsável atual (decisão 4B), conferido antes do motivo, para o POST forjado sem motivo
     * receber a recusa que explica.
     *
     * @return  string|null  O motivo; null sem execução aceita (a primeira delegação da execução não o pede).
     *
     * @throws  DelegacaoRecusada  JA_E_O_RESPONSAVEL, SEM_MOTIVO_DA_TROCA ou TEXTO_LONGO.
     */
    private function motivoDaTroca(int $prospeccaoId, int $colaboradorId, string $motivo): ?string
    {
        $responsavel = $this->portas->vizinhos->prospeccoes->responsavelPelaExecucao($prospeccaoId);

        if ($responsavel === null) {
            return null;
        }

        if ($responsavel['colaboradorId'] === $colaboradorId) {
            throw new DelegacaoRecusada(DelegacaoRecusada::JA_E_O_RESPONSAVEL, Delegacao::EXECUCAO);
        }

        return Delegacao::texto($motivo, DelegacaoRecusada::SEM_MOTIVO_DA_TROCA);
    }

    /**
     * A carga relida dentro da transação, depois da fila travada pela designação: outra delegação ao mesmo
     * colaborador, ao mesmo tempo e para outra prospecção, não o leva além do limite sem justificativa.
     *
     * @throws  DelegacaoRecusada  CARGA_MUDOU.
     */
    private function conferirCarga(int $colaboradorId, int $limite, string $tipo): void
    {
        $outras = ($this->filas->cargas([$colaboradorId], true, $tipo)[$colaboradorId] ?? 0) - 1;

        if ($outras >= $limite) {
            throw new DelegacaoRecusada(DelegacaoRecusada::CARGA_MUDOU, $tipo);
        }
    }

    /**
     * A delegação da Coordenação fecha a sugestão de redirecionamento aberta (só a condução tem); com outra pendente
     * do mesmo tipo, recusa.
     */
    private function fecharSugestao(int $prospeccaoId, int $usuarioId, string $tipo): void
    {
        $aberta = $this->portas->delegacoes->aberta($prospeccaoId, false, $tipo);

        if ($aberta === null) {
            return;
        }

        if ($aberta['situacao'] !== Delegacao::SUGERIDA) {
            throw new DelegacaoRecusada(DelegacaoRecusada::PENDENTE_EXISTENTE, $tipo);
        }

        $this->respostas->gravar($aberta, Delegacao::SUGERIDA, new Resposta(Delegacao::CANCELADA), $usuarioId);
    }
}
