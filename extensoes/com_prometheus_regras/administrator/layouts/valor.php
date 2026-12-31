<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Component\Regras\Administrator\Model\ParametroModel;

/**
 * Valor de um parâmetro como a tela o mostra, pelo tipo: número no formato do idioma, dinheiro com a moeda e, no
 * parâmetro de tempo, o número inteiro com a unidade no plural do idioma ("15 minutos", "1 dia"; decisão 8A). Sem
 * valor, o traço.
 *
 * @var array{valor: string|null, tipo: string, moeda: string|null, unidade?: string|null} $displayData
 */
$valor   = $displayData['valor'];
$unidade = ParametroModel::unidadeNaTela($displayData['unidade'] ?? null, $displayData['tipo']);

if ($valor === null || $valor === '') {
    echo Text::_('COM_PROMETHEUS_REGRAS_SEM_VALOR');

    return;
}

if ($unidade !== null && preg_match('/^-?\d{1,18}$/', $valor)) {
    echo htmlspecialchars(Text::plural(ParametroModel::UNIDADES[$unidade][0], (int) $valor), ENT_QUOTES, 'UTF-8');

    return;
}

$texto = match ($displayData['tipo']) {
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
