<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;

/**
 * Grava na prospecção o resultado do questionário de qualificação (RF-DEM-014): aderência, área principal, áreas de
 * apoio, natureza e o TRL inicial (só se vazio), com a auditoria dos valores antes e depois. Exige o bloqueio de
 * quem grava.
 */
final class Qualificar
{
    public function __construct(private readonly PortasDaProspeccao $portas, private readonly Bloqueio $bloqueio)
    {
    }

    /**
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou encerrada.
     */
    public function executar(int $id, Qualificacao $qualificacao, int $usuarioId): void
    {
        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $this->portas->trilha->transacao->executar(function () use ($id, $qualificacao, $usuarioId): void {
            $status = $this->portas->prospeccoes->travar($id)
                ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

            if (Etapas::final($status)) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
            }

            $antes = $this->portas->prospeccoes->gravarQualificacao($id, $qualificacao);
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores($antes, [
                        'resultado_aderencia' => $qualificacao->resultado,
                        'area'                => $qualificacao->area,
                        'areas_apoio'         => implode(',', $qualificacao->areasDeApoio),
                        'natureza'            => $qualificacao->natureza,
                        'trl_inicial'         => $antes['trl_inicial'] ?? $qualificacao->trlInicial(),
                    ])
            );
        });
    }
}
