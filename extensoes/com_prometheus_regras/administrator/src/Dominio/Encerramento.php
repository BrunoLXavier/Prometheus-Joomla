<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Encerramento de uma dispensa: quem, quando e o motivo, que só o encerramento à mão tem (o da saída da etapa não
 * pede motivo).
 */
final class Encerramento
{
    public function __construct(
        public readonly int $usuarioId,
        public readonly \DateTimeImmutable $quando,
        public readonly ?string $motivo = null
    ) {
    }
}
