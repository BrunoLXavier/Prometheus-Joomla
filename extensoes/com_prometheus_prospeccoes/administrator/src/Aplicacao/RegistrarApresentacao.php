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
 * percepções quando elas mudam (o que dá a marca de atraso).
 */
final class RegistrarApresentacao
{
    public function __construct(private readonly PortasDaProspeccao $portas)
    {
    }

    /**
     * O registro como está gravado, para o controlador guardar antes da gravação da seção e passar a executar().
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente.
     */
    public function antes(int $id): RegistroDaApresentacao
    {
        return $this->portas->prospeccoes->apresentacao($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
    }

    /**
     * @param   RegistroDaApresentacao  $antes  Como estava antes da gravação da seção.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou encerrada ou data futura.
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
    }
}
