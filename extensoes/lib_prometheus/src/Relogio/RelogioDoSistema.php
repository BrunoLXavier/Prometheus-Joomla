<?php

namespace Prometheus\Biblioteca\Relogio;

/**
 * Relógio do servidor.
 */
final class RelogioDoSistema implements Relogio
{
    public function agora(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
