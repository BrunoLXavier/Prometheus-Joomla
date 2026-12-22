<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Recusa 404 da tela que não existe para o registro pedido (registro que não existe, janela que não vale para o status
 * dele), com a chave da biblioteca: o JGLOBAL_RESOURCE_NOT_FOUND do núcleo falta no pacote pt-BR oficial e aparecia
 * cru (ADR 0022).
 */
final class NaoEncontrado
{
    public static function excecao(): \RuntimeException
    {
        Idioma::carregar();

        return new \RuntimeException(Text::_('LIB_PROMETHEUS_NAO_ENCONTRADO'), 404);
    }
}
