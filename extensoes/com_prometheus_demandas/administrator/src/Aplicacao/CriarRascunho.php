<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

/**
 * Cria a nova versão do questionário (RF-DEM-008): um rascunho só de cada vez, que começa como cópia da versão em uso
 * (ou vazio, sem versão publicada).
 */
final class CriarRascunho
{
    public function __construct(private readonly PortasDaDemanda $portas)
    {
    }

    /**
     * @return  int  O id do rascunho.
     *
     * @throws  DemandaRecusada  Já há um rascunho.
     */
    public function executar(int $usuarioId): int
    {
        $id = 0;

        $this->portas->trilha->transacao->executar(function () use ($usuarioId, &$id): void {
            $repositorio = $this->portas->questionario;

            if ($repositorio->idDoRascunho() > 0) {
                throw new DemandaRecusada(DemandaRecusada::JA_HA_RASCUNHO);
            }

            $base = $repositorio->emUso() ?? new Questionario(0, 0, Questionario::RASCUNHO, []);
            $id   = $repositorio->criarRascunho($base, $usuarioId, $this->portas->trilha->relogio->agora());
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria(Contextos::VERSAO, $id, AcaoAuditada::CRIACAO, $usuarioId))
                    ->comValores([], ['situacao' => Questionario::RASCUNHO, 'perguntas' => \count($base->perguntas)])
            );
        });

        return $id;
    }
}
