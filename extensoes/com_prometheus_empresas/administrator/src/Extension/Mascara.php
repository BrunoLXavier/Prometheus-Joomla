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
    public static function cnpj(string $numero): string
    {
        return Cnpj::mascarar($numero);
    }

    /**
     * @return  string|null  O CNPJ da busca sem a máscara (Cnpj::paraBusca()); null se a busca não parece CNPJ.
     */
    public static function cnpjDaBusca(string $texto): ?string
    {
        return Cnpj::paraBusca($texto);
    }
}
