<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Número decimal como o idioma da interface o escreve: separadores de decimal e de milhar vêm do idioma
 * (LIB_PROMETHEUS_SEPARADOR_*). Em pt-BR e es-ES, "1.234,56"; em en-US, "1,234.56". A conversão é de texto para texto,
 * sem ponto flutuante.
 */
final class NumeroNoIdioma
{
    /**
     * @return  string  O decimal com ponto e sem milhar ("1234.56"); o que não está no formato do idioma volta como
     *                  veio, para a validação recusar.
     */
    public static function paraDecimal(string $digitado): string
    {
        [$decimal, $milhar] = self::separadores();

        $texto  = trim($digitado);
        $padrao = '/^-?(?:\d{1,3}(?:' . preg_quote($milhar, '/') . '\d{3})+|\d+)(?:' . preg_quote($decimal, '/')
            . '\d+)?$/';

        return preg_match($padrao, $texto) ? str_replace([$milhar, $decimal], ['', '.'], $texto) : $texto;
    }

    /**
     * @param   string  $decimal  Decimal com ponto, como gravado ("1234.5600").
     * @param   int     $casas    Casas mostradas no mínimo (as da moeda); zeros além delas saem.
     * @param   ?Language  $idioma  Outro idioma que o da tela (o de quem recebe um e-mail); null, o da tela.
     *
     * @return  string  No formato do idioma ("1.234,56"); o que não é decimal volta como veio.
     */
    public static function paraTela(string $decimal, int $casas, ?Language $idioma = null): string
    {
        if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $decimal, $partes)) {
            return $decimal;
        }

        [$separadorDecimal, $milhar] = $idioma === null ? self::separadores() : self::separadoresEm($idioma);

        $fracao  = str_pad(rtrim($partes[3] ?? '', '0'), $casas, '0');
        $inteiro = strrev(implode($milhar, str_split(strrev($partes[2]), 3)));

        return $partes[1] . $inteiro . ($fracao === '' ? '' : $separadorDecimal . $fracao);
    }

    /**
     * @return  array{0: string, 1: string}  Separador decimal e de milhar.
     */
    public static function separadores(): array
    {
        Idioma::carregar();

        return [Text::_('LIB_PROMETHEUS_SEPARADOR_DECIMAL'), Text::_('LIB_PROMETHEUS_SEPARADOR_DE_MILHAR')];
    }

    /**
     * @return  array{0: string, 1: string}  Separador decimal e de milhar num idioma que não é o da tela, com os
     *          textos da biblioteca carregados nele (sem o arquivo desse idioma, os do pt-BR).
     */
    private static function separadoresEm(Language $idioma): array
    {
        $pasta = JPATH_LIBRARIES . '/prometheus';

        if (!$idioma->hasKey('LIB_PROMETHEUS_SEPARADOR_DECIMAL') && !$idioma->load('lib_prometheus', $pasta)) {
            $idioma->load('lib_prometheus', $pasta, 'pt-BR');
        }

        return [$idioma->_('LIB_PROMETHEUS_SEPARADOR_DECIMAL'), $idioma->_('LIB_PROMETHEUS_SEPARADOR_DE_MILHAR')];
    }
}
