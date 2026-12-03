<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Nada depende de uma cotação salva: o registro que a usou guardou uma cópia dela (RD-16).
 */
final class VerificadorDeDependenciasDaCotacao implements VerificadorDeDependencias
{
    public function dependencias(int $id): array
    {
        return [];
    }
}
