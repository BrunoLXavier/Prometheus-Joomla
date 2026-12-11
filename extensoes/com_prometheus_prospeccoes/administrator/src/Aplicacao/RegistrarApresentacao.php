<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;

/**
 * O registro da apresentação ou visita (RF-APR-001, RN-53, C16), depois da gravação da seção pelo ciclo AdminModel →
 * Table e na mesma transação (a posse foi conferida pelo controlador): recusa data futura, grava o instante das
 * percepções quando elas mudam (o que dá a marca de atraso) e, com o registro completo, calcula a temperatura.
 */
final class RegistrarApresentacao
{
    public function __construct(
        private readonly PortasDaProspeccao $portas,
        private readonly AvaliarTemperatura $temperatura
    ) {
    }

    /**
     * @param   RegistroDaApresentacao  $antes  Como estava antes da gravação da seção.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou encerrada, data futura ou parâmetro fora do formato.
     */
    public function executar(int $id, RegistroDaApresentacao $antes, int $usuarioId): void
    {
        $prospeccoes = $this->portas->prospeccoes;
        $status      = $prospeccoes->travar($id) ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if (Etapas::final($status)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
        }

        $depois = $prospeccoes->apresentacao($id) ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        $agora  = $this->portas->trilha->relogio->agora();
        $depois->conferirDatas($agora);

        if ($depois->percepcoesMudaramDesde($antes)) {
            $anterior = $prospeccoes->marcarPercepcoes($id, $agora);
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores(
                        ['percepcoes_registradas_em' => $anterior],
                        ['percepcoes_registradas_em' => $agora->setTimezone(new \DateTimeZone('UTC'))
                            ->format('Y-m-d H:i:s')]
                    )
            );
        }

        if ($depois->completo()) {
            $this->temperatura->executar($id, AvaliarTemperatura::REGISTRO, $usuarioId);
        }
    }
}
