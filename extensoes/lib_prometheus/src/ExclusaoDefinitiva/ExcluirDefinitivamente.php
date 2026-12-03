<?php

namespace Prometheus\Biblioteca\ExclusaoDefinitiva;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Valor\Motivo;

/**
 * Exclusão definitiva (RD-14, RF-BAS-002): exige motivo e o bloqueio de quem age, recusa valor protegido (RD-19) e
 * registro de que algo depende, com a lista; sem dependência, apaga e audita numa só transação. A permissão, só do
 * Administrador, é conferida pelo controlador (prometheus.excluir_definitivo).
 */
final class ExcluirDefinitivamente implements CasoComMotivo
{
    public function __construct(
        private readonly RepositorioExcluivel $repositorio,
        private readonly VerificadorDeDependencias $verificador,
        private readonly PortasComuns $portas
    ) {
    }

    public function executar(ComandoComMotivo $comando): void
    {
        $motivo = new Motivo($comando->motivo);
        $dados  = $this->repositorio->dados($comando->id) ?? throw new RegistroInexistente($comando->id);

        $this->portas->bloqueio->exigir($this->portas->contexto, $comando->id, $comando->usuarioId);

        if ($this->repositorio->protegido($comando->id)) {
            throw new ExclusaoRecusada(ExclusaoRecusada::PROTEGIDO);
        }

        $dependencias = $this->verificador->dependencias($comando->id);

        if ($dependencias !== []) {
            throw new ExclusaoRecusada(ExclusaoRecusada::TEM_DEPENDENCIAS, $dependencias);
        }

        $evento = (new EventoDeAuditoria(
            $this->portas->contexto,
            $comando->id,
            AcaoAuditada::EXCLUSAO_DEFINITIVA,
            $comando->usuarioId
        ))->comValores($dados, [])->comMotivo($motivo->texto);

        $this->portas->transacao->executar(function () use ($comando, $evento): void {
            $this->repositorio->excluir($comando->id);
            $this->portas->auditoria->registrar($evento);
        });
    }
}
