<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Factory;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Acha, pelo serviço público do componente (bootComponent()), quem fornece os dados dos campos.
 */
final class Fontes
{
    /**
     * Componente dono dos domínios e das moedas.
     */
    public const CONFIGURACAO = 'com_prometheus_configuracao';

    /**
     * @return  FonteDosCampos|null  Null se o com_prometheus_configuracao não está instalado.
     */
    public static function dosCampos(): ?FonteDosCampos
    {
        $componente = Factory::getApplication()->bootComponent(self::CONFIGURACAO);

        return $componente instanceof FonteDosCampos ? $componente : null;
    }

    /**
     * @param   string  $opcao  Componente dono do registro relacionado (com_prometheus_<capacidade>).
     *
     * @return  FonteDeRelacao|null  Null se o componente não está instalado ou não fornece rótulos.
     */
    public static function daRelacao(string $opcao): ?FonteDeRelacao
    {
        $componente = Factory::getApplication()->bootComponent($opcao);

        return $componente instanceof FonteDeRelacao ? $componente : null;
    }
}
