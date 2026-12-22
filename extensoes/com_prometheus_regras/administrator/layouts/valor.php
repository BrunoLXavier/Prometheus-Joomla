<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;

/**
 * Valor de um parâmetro como a tela o mostra, pelo tipo: número no formato do idioma, dias e minutos com a unidade,
 * dinheiro com a moeda. Sem valor, o traço.
 *
 * @var array{valor: string|null, tipo: string, moeda: string|null} $displayData
 */
$valor = $displayData['valor'];

if ($valor === null || $valor === '') {
    echo Text::_('COM_PROMETHEUS_REGRAS_SEM_VALOR');

    return;
}

$texto = match ($displayData['tipo']) {
    'dias'     => Text::sprintf('COM_PROMETHEUS_REGRAS_VALOR_DIAS', $valor),
    'minutos'  => Text::sprintf('COM_PROMETHEUS_REGRAS_VALOR_MINUTOS', $valor),
    'decimal'  => NumeroNoIdioma::paraTela($valor, 0),
    'limitado' => NumeroNoIdioma::paraTela($valor, 0),
    'dinheiro' => Text::sprintf(
        'COM_PROMETHEUS_REGRAS_VALOR_DINHEIRO',
        (string) $displayData['moeda'],
        NumeroNoIdioma::paraTela($valor, 2)
    ),
    default    => $valor,
};

echo htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
