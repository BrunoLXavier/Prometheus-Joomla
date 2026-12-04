<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Relogio\Relogio;

/**
 * Dublê do relógio: sempre o mesmo instante, em UTC (RD-06).
 */
final class RelogioParado implements Relogio
{
    private readonly \DateTimeImmutable $agora;

    public function __construct(string $agora)
    {
        $this->agora = new \DateTimeImmutable($agora, new \DateTimeZone('UTC'));
    }

    public function agora(): \DateTimeImmutable
    {
        return $this->agora;
    }
}
