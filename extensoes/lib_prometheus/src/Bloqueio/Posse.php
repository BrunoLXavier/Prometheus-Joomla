<?php

namespace Prometheus\Biblioteca\Bloqueio;

/**
 * Quem tem um registro aberto para edição, desde quando e o último sinal de vida da tela (datas em UTC).
 */
final class Posse
{
    /**
     * @param   int                      $usuarioId    Quem edita.
     * @param   \DateTimeImmutable       $desde        Quando abriu.
     * @param   \DateTimeImmutable|null  $ultimoSinal  Último sinal de vida da tela; null antes do primeiro.
     */
    public function __construct(
        public readonly int $usuarioId,
        public readonly \DateTimeImmutable $desde,
        public readonly ?\DateTimeImmutable $ultimoSinal
    ) {
        if ($usuarioId <= 0) {
            throw new \InvalidArgumentException('usuarioId');
        }
    }
}
