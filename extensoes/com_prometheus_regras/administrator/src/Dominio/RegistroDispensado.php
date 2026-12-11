<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * O registro para o qual um requisito é dispensado: o contexto (com_prometheus_<capacidade>.<entidade>, como o motor
 * das transições o nomeia) e o número dele.
 */
final class RegistroDispensado
{
    /**
     * @throws  \InvalidArgumentException  Contexto vazio ou número que não é de registro.
     */
    public function __construct(
        public readonly string $contexto,
        public readonly int $id
    ) {
        if ($contexto === '' || $id < 1) {
            throw new \InvalidArgumentException('registro: ' . $contexto . '.' . $id);
        }
    }
}
