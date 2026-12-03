<?php

namespace Prometheus\Biblioteca\Inativacao;

use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\Situacao;

/**
 * O passo comum a Inativar e Reativar: confere motivo, existência, bloqueio e situação atual, grava e audita.
 */
final class MudancaDeSituacao
{
    public function __construct(
        private readonly RepositorioInativavel $repositorio,
        private readonly PortasComuns $portas
    ) {
    }

    /**
     * @param   ComandoComMotivo  $comando  Pedido.
     * @param   Situacao          $nova     Situação depois.
     * @param   string            $acao     AcaoAuditada::INATIVACAO ou REATIVACAO.
     *
     * @throws  \DomainException  MotivoVazio, RegistroInexistente, SemBloqueio, InativacaoRecusada.
     */
    public function executar(ComandoComMotivo $comando, Situacao $nova, string $acao): void
    {
        $motivo = new Motivo($comando->motivo);
        $atual  = $this->repositorio->situacao($comando->id);

        $this->portas->bloqueio->exigir($this->portas->contexto, $comando->id, $comando->usuarioId);

        if ($nova === Situacao::Inativo && $this->repositorio->protegido($comando->id)) {
            throw new InativacaoRecusada(InativacaoRecusada::PROTEGIDO);
        }

        if ($atual === $nova) {
            $codigo = $nova === Situacao::Inativo ? InativacaoRecusada::ESTA_INATIVO : InativacaoRecusada::ESTA_ATIVO;

            throw new InativacaoRecusada($codigo);
        }

        $this->repositorio->mudarSituacao($comando->id, $nova, $motivo);

        $evento = new EventoDeAuditoria($this->portas->contexto, $comando->id, $acao, $comando->usuarioId);
        $this->portas->auditoria->registrar(
            $evento->comValores(['situacao' => $atual->value], ['situacao' => $nova->value])->comMotivo($motivo->texto)
        );
    }
}
