<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\AvisosDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Redirecionamento;

/**
 * A sugestão do redirecionamento (RF-DEL-009, RN-33): abre quando o questionário grava uma área principal que não é a
 * do Líder (sem pendente e com a prospecção aberta) e fecha quando a área muda, a prospecção se encerra ou o
 * questionário volta à área do Líder. A troca da área à mão só fecha: o questionário é o único que abre. A mudança
 * de status ou de área chega pela gravação de quem mudou (depoisDaMudanca), nunca pela leitura da ficha.
 */
final class Redirecionar
{
    public function __construct(
        private readonly PortasDaDelegacao $portas,
        private readonly RespostaDaDelegacao $respostas
    ) {
    }

    /**
     * O questionário gravou a qualificação: abre, mantém ou fecha a sugestão.
     */
    public function depoisDoQuestionario(int $prospeccaoId, int $usuarioId): void
    {
        $prospeccao = $this->portas->vizinhos->prospeccoes->prospeccao($prospeccaoId);

        if ($prospeccao === null) {
            return;
        }

        $lider  = $this->portas->vizinhos->colaboradores->colaborador($prospeccao['liderId']);
        $aberta = $this->portas->delegacoes->aberta($prospeccaoId);
        $abre   = Redirecionamento::deveAbrir(
            $prospeccao['area'],
            (string) ($lider['area'] ?? ''),
            $aberta !== null && $aberta['situacao'] === Delegacao::PENDENTE,
            $prospeccao['encerrada']
        );

        if ($aberta !== null && $aberta['situacao'] === Delegacao::SUGERIDA) {
            if ($abre && $aberta['area'] === $prospeccao['area']) {
                return;
            }

            $this->fechar($aberta, $prospeccao, $usuarioId);
        }

        if ($abre) {
            $this->abrir($prospeccaoId, $prospeccao['area'], $usuarioId);
        }
    }

    /**
     * A sugestão aberta que ainda vale, para a ficha; só lê (quem a fecha é a gravação que muda a prospecção).
     *
     * @return  array<string, mixed>|null
     */
    public function aberta(int $prospeccaoId): ?array
    {
        $aberta     = $this->portas->delegacoes->aberta($prospeccaoId);
        $prospeccao = $this->portas->vizinhos->prospeccoes->prospeccao($prospeccaoId);

        if ($aberta === null || $aberta['situacao'] !== Delegacao::SUGERIDA || $prospeccao === null) {
            return null;
        }

        return Redirecionamento::valeAinda((string) $aberta['area'], $prospeccao['area'], $prospeccao['encerrada'])
            ? $aberta : null;
    }

    /**
     * A prospecção mudou de status ou de área (na transação de quem gravou): a prospecção encerrada cancela a
     * pendente (RF-DEL-008, com o aviso ao designado), e a sugestão que já não vale se fecha, em nome de quem gravou;
     * os dois gravam o motivo do sistema (decisão 10A). A leitura trava a aberta pelo índice de aberta_de, na última
     * versão confirmada: a resposta que chegou no meio (aceite, recusa, cancelamento) a tira do índice, e não há nada
     * a fechar. A aberta gravada por outra transação depois da primeira leitura desta (uma delegação nova no lugar da
     * sugestão, ou a mesma alterada) faz o banco desfazer a transação inteira de quem gravou (1020; 1213 no impasse).
     *
     * @throws  DelegacaoRecusada  SIMULTANEA: a delegação aberta mudou no meio da gravação.
     */
    public function depoisDaMudanca(int $prospeccaoId, int $usuarioId): void
    {
        $aberta     = $this->portas->delegacoes->aberta($prospeccaoId, true);
        $prospeccao = $this->portas->vizinhos->prospeccoes->prospeccao($prospeccaoId);

        if ($aberta === null || $prospeccao === null) {
            return;
        }

        $sugerida = $aberta['situacao'] === Delegacao::SUGERIDA;
        $vale     = $sugerida
            ? Redirecionamento::valeAinda((string) $aberta['area'], $prospeccao['area'], $prospeccao['encerrada'])
            : !$prospeccao['encerrada'];

        if ($vale) {
            return;
        }

        $motivo = $sugerida ? $this->motivoDaSugestao($prospeccao) : $this->portas->avisos->motivoAutomatico(
            AvisosDaDelegacao::MOTIVO_PENDENTE_ENCERRADA,
            $prospeccao['nomeDoStatus']
        );
        $this->respostas->gravar(
            $aberta,
            $sugerida ? Delegacao::SUGERIDA : Delegacao::PENDENTE,
            new Resposta(Delegacao::CANCELADA, $motivo),
            $usuarioId
        );

        if (!$sugerida) {
            $this->portas->avisos->canceladaAutomatica((int) $aberta['id']);
        }
    }

    private function abrir(int $prospeccaoId, string $area, int $usuarioId): void
    {
        $linha = [
            'prospeccao_id' => $prospeccaoId,
            'area'          => $area,
            'situacao'      => Delegacao::SUGERIDA,
            'origem'        => Delegacao::REDIRECIONADA,
        ];

        $this->portas->trilha->transacao->executar(function () use ($linha, $usuarioId): void {
            try {
                $id = $this->portas->delegacoes->inserir($linha + ['delegado_por' => $usuarioId]);
            } catch (DelegacaoRecusada) {
                // Uma delegação pendente chegou primeiro: ela vale, e a sugestão não abre.
                return;
            }

            $this->portas->trilha->auditar($id, AcaoAuditada::CRIACAO, $usuarioId, [[], $linha]);
        });
    }

    /**
     * @param   array<string, mixed>  $aberta
     * @param   array<string, mixed>  $prospeccao  Como o serviço das Prospecções a devolve.
     */
    private function fechar(array $aberta, array $prospeccao, int $usuarioId): void
    {
        $motivo = $this->motivoDaSugestao($prospeccao);

        $this->portas->trilha->transacao->executar(function () use ($aberta, $motivo, $usuarioId): void {
            $this->respostas->gravar(
                $aberta,
                Delegacao::SUGERIDA,
                new Resposta(Delegacao::CANCELADA, $motivo),
                $usuarioId
            );
        });
    }

    /**
     * @param   array<string, mixed>  $prospeccao
     */
    private function motivoDaSugestao(array $prospeccao): string
    {
        return $prospeccao['encerrada']
            ? $this->portas->avisos->motivoAutomatico(AvisosDaDelegacao::MOTIVO_SUGESTAO_ENCERRADA)
            : $this->portas->avisos->motivoAutomatico(AvisosDaDelegacao::MOTIVO_SUGESTAO_AREA, $prospeccao['area']);
    }
}
