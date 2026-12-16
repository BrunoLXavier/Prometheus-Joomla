<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Language\Language;
use Prometheus\Biblioteca\Valor\Moeda;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O formato único do dinheiro na tela: o símbolo do cadastro de moedas e o número no formato do idioma, nas casas
 * da moeda ("R$ 450.000,00"). Sem símbolo no cadastro, vale o código ISO.
 */
final class DinheiroNaTela
{
    /**
     * @param   ?string    $decimal  O valor em decimal com ponto ("450000.0000"); nulo ou vazio, sem valor.
     * @param   ?Language  $idioma   Outro idioma que o da tela (o de quem recebe um e-mail); null, o da tela.
     *
     * @return  string  O dinheiro para a tela; '' sem valor.
     */
    public static function formatar(?string $decimal, Moeda $moeda, ?Language $idioma = null): string
    {
        if ($decimal === null || $decimal === '') {
            return '';
        }

        return self::simbolo($moeda) . ' ' . NumeroNoIdioma::paraTela($decimal, $moeda->casas, $idioma);
    }

    public static function simbolo(Moeda $moeda): string
    {
        return $moeda->simbolo !== '' ? $moeda->simbolo : $moeda->codigoIso;
    }
}
