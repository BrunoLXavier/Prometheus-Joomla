<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\NomesDosColaboradores;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Troca o Líder (RN-02, RF-DEL-008): só pelo aceite da delegação, que chama pelo serviço; a edição da ficha não o
 * troca. Exige o bloqueio de quem grava. Um Líder por prospecção, com auditoria do anterior e do novo: a linha da
 * trilha é a "Delegação da condução", com o nome de quem passou a conduzir, que o Histórico mostra (decisão 4B).
 */
final class TrocarLider
{
    public function __construct(
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly NomesDosColaboradores $nomes
    ) {
    }

    /**
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou encerrada, ou colaborador inválido.
     */
    public function executar(int $id, int $colaboradorId, int $usuarioId): void
    {
        if ($colaboradorId <= 0) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::SEM_LIDER);
        }

        if ($this->portas->vizinhos->pessoas->colaboradores([$colaboradorId]) === []) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::LIDER_INATIVO);
        }

        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $this->portas->trilha->transacao->executar(function () use ($id, $colaboradorId, $usuarioId): void {
            $status = $this->portas->prospeccoes->travar($id)
                ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

            if (Etapas::final($status)) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
            }

            $anterior = $this->portas->prospeccoes->trocarLider($id, $colaboradorId);
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria(
                    $this->portas->trilha->contexto,
                    $id,
                    AcaoAuditada::DELEGACAO_DA_CONDUCAO,
                    $usuarioId
                ))->comValores($this->comNome($anterior), $this->comNome($colaboradorId))
            );
        });
    }

    /**
     * @return  array<string, int|string>  O Líder e o nome dele, se o cadastro o tem.
     */
    private function comNome(int $colaboradorId): array
    {
        $nome = $colaboradorId > 0 ? $this->nomes->nome($colaboradorId) : '';

        return ['lider_id' => $colaboradorId] + ($nome === '' ? [] : [EventoDeAuditoria::PESSOA => $nome]);
    }
}
