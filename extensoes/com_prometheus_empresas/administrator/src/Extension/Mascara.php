<?php

namespace Prometheus\Component\Empresas\Administrator\Extension;

use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A máscara do CNPJ para as telas, que não enxergam o domínio.
 */
final class Mascara
{
    public static function cnpj(string $digitos): string
    {
        return Cnpj::mascarar($digitos);
    }
}
