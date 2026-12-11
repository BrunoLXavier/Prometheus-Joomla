<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * O cancelamento da pendente (RF-DEL-008): por quem delegou ou pela Coordenação, com motivo; o designado e quem delegou
 * recebem o aviso (menos quem cancelou).
 */
final class Cancelar
{
    public function __construct(
        private readonly PortasDaDelegacao $portas,
        private readonly RespostaDaDelegacao $respostas
    ) {
    }

    /**
     * @param   bool  $qualquer  Se quem cancela pode cancelar qualquer pendente (a Coordenação).
     *
     * @throws  DelegacaoRecusada
     */
    public function executar(int $id, string $motivo, int $usuarioId, bool $qualquer): void
    {
        $linha = $this->portas->delegacoes->delegacao($id);

        if ($linha === null || $linha['origem'] !== Delegacao::DELEGADA) {
            throw new DelegacaoRecusada(DelegacaoRecusada::INEXISTENTE);
        }

        if (!$qualquer && (int) $linha['delegado_por'] !== $usuarioId) {
            throw new DelegacaoRecusada(DelegacaoRecusada::NAO_PODE_CANCELAR);
        }

        $motivo = Delegacao::texto($motivo, DelegacaoRecusada::SEM_MOTIVO);

        $this->portas->trilha->transacao->executar(function () use ($linha, $motivo, $usuarioId): void {
            $this->respostas->gravar(
                $linha,
                Delegacao::PENDENTE,
                new Resposta(Delegacao::CANCELADA, $motivo),
                $usuarioId
            );
        });

        $this->portas->avisos->cancelada($id, $usuarioId);
    }
}
