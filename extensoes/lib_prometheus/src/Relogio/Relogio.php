<?php

namespace Prometheus\Biblioteca\Relogio;

/**
 * Hora atual, sempre em UTC. A exibição em America/Sao_Paulo é do Joomla (HTMLHelper::date).
 */
interface Relogio
{
    public function agora(): \DateTimeImmutable;
}
