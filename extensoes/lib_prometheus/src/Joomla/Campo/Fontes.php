<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Valor\Moeda;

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
     * @return  Moeda|null  A moeda base vigente; null sem a Configuração, sem o parâmetro moeda_base vigente ou com
     *                      a moeda fora do cadastro (quem chama trata como "sem moeda base").
     */
    public static function moedaBase(): ?Moeda
    {
        try {
            return self::dosCampos()?->moedaBase();
        } catch (\DomainException) {
            return null;
        }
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

    /**
     * @param   string  $opcao  Componente dono do registro (com_prometheus_<capacidade>).
     *
     * @return  BuscaDeRelacao|null  Null se o componente não está instalado ou não acha registros pelo texto.
     */
    public static function daBusca(string $opcao): ?BuscaDeRelacao
    {
        $componente = Factory::getApplication()->bootComponent($opcao);

        return $componente instanceof BuscaDeRelacao ? $componente : null;
    }
}
