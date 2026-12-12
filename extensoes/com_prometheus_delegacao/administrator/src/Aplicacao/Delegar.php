<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * Delegar a condução (RF-DEL-001 a 006, RN-34, RN-37, RN-38): a Coordenação escolhe alguém da fila de condução da
 * área; carga cheia, fora da ordem da fila ou fila esgotada exige justificativa, e o desvio fica gravado. A delegação
 * fica pendente até a resposta; o designado vai para o fim da fila agora (especificação, "designado ao fim da fila na
 * delegação") e recebe o aviso por e-mail depois da gravação. A sugestão de redirecionamento aberta se fecha.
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
     * @return  int  A delegação.
     *
     * @throws  DelegacaoRecusada | \DomainException  Recusa da delegação ou da fila (traduzida).
     */
    public function executar(PedidoDeDelegacao $pedido, int $usuarioId): int
    {
        $prospeccao = ProspeccaoAberta::de($this->portas->vizinhos->prospeccoes, $pedido->prospeccaoId);
        $area       = $pedido->area !== '' ? $pedido->area : $prospeccao['area'];

        if ($area === '') {
            throw new DelegacaoRecusada(DelegacaoRecusada::SEM_AREA);
        }

        $fila      = $this->filas->de($area);
        $escolhido = $fila->candidato($pedido->colaboradorId)
            ?? throw new DelegacaoRecusada(DelegacaoRecusada::FORA_DA_FILA);
        $exige     = $fila->exigeJustificativa($escolhido);
        $linha     = [
            'prospeccao_id'  => $prospeccao['id'],
            'colaborador_id' => $escolhido->colaboradorId,
            'area'           => $area,
            'situacao'       => Delegacao::PENDENTE,
            'origem'         => Delegacao::DELEGADA,
            'sugerido_id'    => $fila->sugerido()?->colaboradorId,
            'carga'          => $escolhido->carga,
            'limite'         => $fila->limite,
            'justificativa'  => $exige ? Delegacao::texto($pedido->justificativa, DelegacaoRecusada::SEM_JUSTIFICATIVA)
                : null,
        ] + $fila->desvios($escolhido);
        $id        = $this->gravar($linha, $usuarioId);

        $this->portas->avisos->recebida($id);

        return $id;
    }

    /**
     * @param   array<string, mixed>  $linha  A delegação a gravar.
     *
     * @return  int  A delegação.
     */
    private function gravar(array $linha, int $usuarioId): int
    {
        $id = 0;

        $this->portas->trilha->transacao->executar(function () use (&$id, $linha, $usuarioId): void {
            $this->fecharSugestao((int) $linha['prospeccao_id'], $usuarioId);
            // A fila se trava antes da inserção: duas delegações na mesma área não chegam a travar uma à outra.
            $this->portas->vizinhos->colaboradores->designar((int) $linha['colaborador_id'], (string) $linha['area']);
            $id = $this->portas->delegacoes->inserir($linha + ['delegado_por' => $usuarioId]);

            if ($linha['justificativa'] === null) {
                $this->conferirCarga((int) $linha['colaborador_id'], (int) $linha['limite']);
            }

            $this->portas->trilha->auditar($id, AcaoAuditada::CRIACAO, $usuarioId, [[], $linha]);
        });

        return $id;
    }

    /**
     * A carga relida dentro da transação, depois da fila travada pela designação: outra delegação ao mesmo
     * colaborador, ao mesmo tempo e para outra prospecção, não o leva além do limite sem justificativa.
     *
     * @throws  DelegacaoRecusada  CARGA_MUDOU.
     */
    private function conferirCarga(int $colaboradorId, int $limite): void
    {
        $outras = ($this->filas->cargas([$colaboradorId], true)[$colaboradorId] ?? 0) - 1;

        if ($outras >= $limite) {
            throw new DelegacaoRecusada(DelegacaoRecusada::CARGA_MUDOU);
        }
    }

    /**
     * A delegação da Coordenação fecha a sugestão de redirecionamento aberta; com outra pendente, recusa.
     */
    private function fecharSugestao(int $prospeccaoId, int $usuarioId): void
    {
        $aberta = $this->portas->delegacoes->aberta($prospeccaoId);

        if ($aberta === null) {
            return;
        }

        if ($aberta['situacao'] !== Delegacao::SUGERIDA) {
            throw new DelegacaoRecusada(DelegacaoRecusada::PENDENTE_EXISTENTE);
        }

        $this->respostas->gravar($aberta, Delegacao::SUGERIDA, new Resposta(Delegacao::CANCELADA), $usuarioId);
    }
}
