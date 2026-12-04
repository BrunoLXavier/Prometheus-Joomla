<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;

/**
 * Dublê da trilha de auditoria: guarda os eventos e, se pedido, falha como a gravação no banco.
 */
final class AuditoriaEmMemoria implements Auditoria
{
    /** @var list<EventoDeAuditoria> */
    public array $eventos = [];

    public bool $falhar = false;

    public function registrar(EventoDeAuditoria $e): void
    {
        if ($this->falhar) {
            throw new \RuntimeException('auditoria fora do ar');
        }

        $this->eventos[] = $e;
    }

    public function unico(): EventoDeAuditoria
    {
        if (\count($this->eventos) !== 1) {
            throw new \LogicException(\count($this->eventos) . ' eventos na trilha; esperado 1');
        }

        return $this->eventos[0];
    }
}
