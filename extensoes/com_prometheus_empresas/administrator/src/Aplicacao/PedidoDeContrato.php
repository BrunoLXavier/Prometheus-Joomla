<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

/**
 * Os campos do contrato anterior que as regras conferem (RF-ORG-004).
 */
final class PedidoDeContrato
{
    /**
     * @param   int     $empresaId  Empresa do contrato.
     * @param   string  $origem     Código da origem (domínio origem_contrato).
     * @param   string  $numero     Número, como digitado.
     * @param   string  $data       AAAA-MM-DD.
     */
    public function __construct(
        public readonly int $empresaId,
        public readonly string $origem,
        public readonly string $numero,
        public readonly string $data
    ) {
    }
}
