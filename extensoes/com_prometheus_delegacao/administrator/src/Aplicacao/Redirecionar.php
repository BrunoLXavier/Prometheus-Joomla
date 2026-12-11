<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Redirecionamento;

/**
 * A sugestão do redirecionamento (RF-DEL-009, RN-33): abre quando o questionário grava uma área principal que não é a
 * do Líder (sem pendente e com a prospecção aberta) e fecha quando a área muda, a prospecção se encerra ou o
 * questionário volta à área do Líder. A troca da área à mão só fecha: o questionário é o único que abre.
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

            $this->fechar($aberta, $usuarioId);
        }

        if ($abre) {
            $this->abrir($prospeccaoId, $prospeccao['area'], $usuarioId);
        }
    }

    /**
     * @return  array<string, mixed>|null  A sugestão aberta que ainda vale; a que deixou de valer (área trocada à mão,
     *                                     prospecção encerrada) se fecha aqui.
     */
    public function aberta(int $prospeccaoId, int $usuarioId): ?array
    {
        $aberta     = $this->portas->delegacoes->aberta($prospeccaoId);
        $prospeccao = $this->portas->vizinhos->prospeccoes->prospeccao($prospeccaoId);

        if ($aberta === null || $aberta['situacao'] !== Delegacao::SUGERIDA || $prospeccao === null) {
            return null;
        }

        if (Redirecionamento::valeAinda((string) $aberta['area'], $prospeccao['area'], $prospeccao['encerrada'])) {
            return $aberta;
        }

        try {
            $this->fechar($aberta, $usuarioId);
        } catch (DelegacaoRecusada) {
            // Outra página a fechou ou alguém a assumiu ao mesmo tempo: já não está aberta.
        }

        return null;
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
     */
    private function fechar(array $aberta, int $usuarioId): void
    {
        $this->portas->trilha->transacao->executar(function () use ($aberta, $usuarioId): void {
            $this->respostas->gravar($aberta, Delegacao::SUGERIDA, new Resposta(Delegacao::CANCELADA), $usuarioId);
        });
    }
}
