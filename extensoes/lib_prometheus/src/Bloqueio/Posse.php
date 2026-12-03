<?php

namespace Prometheus\Biblioteca\Bloqueio;

/**
 * Quem tem um registro aberto para edição, desde quando (null se o check-out veio sem a hora) e o último sinal de vida
 * da tela (datas em UTC).
 */
final class Posse
{
    /**
     * @param   int                      $usuarioId    Quem edita.
     * @param   \DateTimeImmutable|null  $desde        Quando abriu; null se não se sabe.
     * @param   \DateTimeImmutable|null  $ultimoSinal  Último sinal de vida da tela; null antes do primeiro.
     */
    public function __construct(
        public readonly int $usuarioId,
        public readonly ?\DateTimeImmutable $desde,
        public readonly ?\DateTimeImmutable $ultimoSinal
    ) {
        if ($usuarioId <= 0) {
            throw new \InvalidArgumentException('usuarioId');
        }
    }
}
