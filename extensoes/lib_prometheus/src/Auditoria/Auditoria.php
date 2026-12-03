<?php

namespace Prometheus\Biblioteca\Auditoria;

/**
 * Porta da trilha de auditoria (RD-05, RD-12); a trilha não se apaga nem se edita.
 */
interface Auditoria
{
    public function registrar(EventoDeAuditoria $e): void;
}
