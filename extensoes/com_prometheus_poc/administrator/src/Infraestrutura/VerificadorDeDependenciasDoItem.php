<?php

namespace Prometheus\Component\Poc\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Nada depende do item da prova de conceito: a exclusão definitiva só confere o motivo, o bloqueio e a permissão.
 */
final class VerificadorDeDependenciasDoItem implements VerificadorDeDependencias
{
    public function dependencias(int $id): array
    {
        return [];
    }
}
