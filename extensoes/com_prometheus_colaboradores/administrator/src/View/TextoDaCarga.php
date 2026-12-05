<?php

namespace Prometheus\Component\Colaboradores\Administrator\View;

use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A carga contra o limite, como as telas a mostram: "3 de 20", ou "— de 20" sem dado (RN-34, RN-35).
 */
final class TextoDaCarga
{
    public static function de(?int $carga, ?string $limite): string
    {
        $semValor = Text::_('COM_PROMETHEUS_COLABORADORES_SEM_VALOR');

        return Text::sprintf('COM_PROMETHEUS_COLABORADORES_CARGA_DE', $carga ?? $semValor, $limite ?? $semValor);
    }
}
