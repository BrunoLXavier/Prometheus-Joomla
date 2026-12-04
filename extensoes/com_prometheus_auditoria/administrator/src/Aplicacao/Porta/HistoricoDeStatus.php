<?php

namespace Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta;

use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;

/**
 * Histórico de status (RN-73): só recebe linhas novas; não se edita nem se apaga.
 */
interface HistoricoDeStatus
{
    public function registrar(MudancaDeStatus $mudanca): void;
}
