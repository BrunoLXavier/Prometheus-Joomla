<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Nada cita um contrato anterior: ele só conta para a empresa nova (RN-25), que se recalcula na leitura.
 */
final class SemDependencias implements VerificadorDeDependencias
{
    public function dependencias(int $id): array
    {
        return [];
    }
}
