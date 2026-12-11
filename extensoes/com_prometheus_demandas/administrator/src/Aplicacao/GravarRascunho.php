<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

/**
 * Grava as perguntas do rascunho (RF-DEM-008): só o rascunho muda, com o bloqueio de edição de quem grava; resultado
 * e papel precisam estar no domínio, e o papel aparece numa pergunta só.
 */
final class GravarRascunho
{
    public function __construct(private readonly PortasDaDemanda $portas)
    {
    }

    /**
     * @param   list<Pergunta>  $perguntas
     *
     * @throws  DemandaRecusada  Versão que não é rascunho, ou pergunta que o domínio recusa.
     */
    public function executar(int $id, array $perguntas, int $usuarioId): void
    {
        $trilha = $this->portas->trilha;
        $trilha->bloqueio->exigir(Contextos::VERSAO, $id, $usuarioId);

        $trilha->transacao->executar(function () use ($id, $perguntas, $usuarioId, $trilha): void {
            $antes = $this->rascunho($id);
            $regras = $this->portas->vizinhos->regras;
            $antes->comPerguntas($perguntas)->conferirRascunho(
                fn (string $dimensao, string $resultado) => $regras->aceitaResultado($dimensao, $resultado),
                fn (string $papel) => $regras->aceitaPapel($papel)
            );
            $this->portas->questionario->gravarPerguntas($id, $perguntas, $usuarioId, $trilha->relogio->agora());
            $trilha->auditoria->registrar(
                (new EventoDeAuditoria(Contextos::VERSAO, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores(['perguntas' => \count($antes->perguntas)], ['perguntas' => \count($perguntas)])
            );
        });
    }

    /**
     * @throws  DemandaRecusada  Versão inexistente ou que não é rascunho.
     */
    private function rascunho(int $id): Questionario
    {
        $situacao = $this->portas->questionario->travar($id)
            ?? throw new DemandaRecusada(DemandaRecusada::INEXISTENTE);

        if ($situacao !== Questionario::RASCUNHO) {
            throw new DemandaRecusada(DemandaRecusada::NAO_E_RASCUNHO);
        }

        return $this->portas->questionario->versao($id) ?? throw new DemandaRecusada(DemandaRecusada::INEXISTENTE);
    }
}
