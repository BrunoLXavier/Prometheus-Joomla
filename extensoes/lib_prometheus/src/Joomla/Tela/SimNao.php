<?php

namespace Prometheus\Biblioteca\Joomla\Tela;

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * "Sim" ou "Não" de uma coluna ou de um dado de leitura, pelas chaves da biblioteca e não por JYES e JNO do núcleo,
 * que o pacote pt-BR oficial traduz como "Nunca" (ADR 0022).
 */
final class SimNao
{
    public static function texto(bool $sim): string
    {
        Idioma::carregar();

        return Text::_($sim ? 'LIB_PROMETHEUS_SIM' : 'LIB_PROMETHEUS_NAO');
    }
}
