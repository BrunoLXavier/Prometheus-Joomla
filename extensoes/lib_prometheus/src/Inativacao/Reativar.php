<?php

namespace Prometheus\Biblioteca\Inativacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Valor\Situacao;

/**
 * Reativa um registro inativo (RD-10, RF-BAS-001): exige o bloqueio de quem age e motivo, grava e audita com o motivo.
 */
final class Reativar implements CasoComMotivo
{
    private readonly MudancaDeSituacao $mudanca;

    public function __construct(RepositorioInativavel $repositorio, PortasComuns $portas)
    {
        $this->mudanca = new MudancaDeSituacao($repositorio, $portas);
    }

    public function executar(ComandoComMotivo $comando): void
    {
        $this->mudanca->executar($comando, Situacao::Ativo, AcaoAuditada::REATIVACAO);
    }
}
