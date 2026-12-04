<?php

namespace Prometheus\Biblioteca\Joomla;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Nome traduzido de um componente do Prometheus, o do seu .sys.ini, para as mensagens que citam outro componente (a
 * ponte e a regra das transições).
 */
final class NomeDoComponente
{
    /**
     * @param   string  $opcao  com_prometheus_<capacidade>.
     *
     * @return  string  O nome; sem tradução, ou fora do padrão do Prometheus, a própria opção.
     */
    public static function de(string $opcao): string
    {
        if (!preg_match('/^com_prometheus_[a-z0-9_]+$/', $opcao)) {
            return $opcao;
        }

        $idioma = Factory::getApplication()->getLanguage();
        $idioma->load($opcao . '.sys', JPATH_ADMINISTRATOR . '/components/' . $opcao);
        $chave = strtoupper($opcao);

        return $idioma->hasKey($chave) ? Text::_($chave) : $opcao;
    }
}
