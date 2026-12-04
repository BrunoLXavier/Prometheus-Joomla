<?php

namespace Prometheus\Component\Empresas\Administrator\View;

use Prometheus\Biblioteca\Joomla\Campo\Fontes;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Rótulo de um valor de domínio no idioma de quem vê, lido uma vez por código na requisição (as listas repetem
 * porte, UF e tipo em muitas linhas).
 */
final class Rotulos
{
    /**
     * @var array<string, array<string, string>>
     */
    private static array $lidos = [];

    public static function de(string $dominio, ?string $codigo): string
    {
        if ($codigo === null || $codigo === '') {
            return '';
        }

        if (!isset(self::$lidos[$dominio][$codigo])) {
            $fonte                           = Fontes::dosCampos();
            self::$lidos[$dominio][$codigo] = $fonte === null ? $codigo : $fonte->rotulo($dominio, $codigo);
        }

        return self::$lidos[$dominio][$codigo];
    }
}
