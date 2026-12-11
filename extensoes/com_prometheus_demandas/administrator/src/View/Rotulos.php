<?php

namespace Prometheus\Component\Demandas\Administrator\View;

use Prometheus\Biblioteca\Joomla\Campo\Fontes;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Textos dos valores de domínio nas telas do questionário: o rótulo do valor no idioma de quem vê (o código, sem a
 * Configuração).
 */
final class Rotulos
{
    /** Dimensão dos pontos => domínio dos resultados dela. */
    public const DIMENSOES = [
        'aderencia' => 'resultado_aderencia',
        'area'      => 'area',
        'natureza'  => 'natureza_servico',
    ];

    /** Dimensão => chave do nome dela. */
    public const NOMES = [
        'aderencia' => 'COM_PROMETHEUS_DEMANDAS_DIMENSAO_ADERENCIA',
        'area'      => 'COM_PROMETHEUS_DEMANDAS_DIMENSAO_AREA',
        'natureza'  => 'COM_PROMETHEUS_DEMANDAS_DIMENSAO_NATUREZA',
    ];

    public static function valor(string $dominio, string $codigo): string
    {
        if ($codigo === '') {
            return '';
        }

        return Fontes::dosCampos()?->rotulo($dominio, $codigo) ?? $codigo;
    }
}
