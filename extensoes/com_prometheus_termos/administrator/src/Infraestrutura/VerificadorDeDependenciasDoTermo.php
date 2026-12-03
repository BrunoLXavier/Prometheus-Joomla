<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Nenhum registro aponta para o termo do dicionário: os textos o usam pelo sentido, não pelo id. Os sinônimos dele saem
 * junto na exclusão definitiva (chave estrangeira em cascata).
 */
final class VerificadorDeDependenciasDoTermo implements VerificadorDeDependencias
{
    public function dependencias(int $id): array
    {
        return [];
    }
}
