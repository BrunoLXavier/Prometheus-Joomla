<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Regras\Administrator\Model\ParametroModel;
use Prometheus\Component\Regras\Administrator\View\RegraNaTela;

/**
 * Quadro "Parâmetro" da ficha: código, regra de origem, tipo, a renovação anual (só para leitura, quando marcada) e
 * o valor que vale hoje.
 *
 * @var array{view: \Prometheus\Component\Regras\Administrator\View\Parametro\HtmlView} $displayData
 */
$visao = $displayData['view'];
$item  = $visao->item;
?>
<div class="card">
    <div class="card-body">
        <h2 class="card-title h5"><?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_PARAMETRO'); ?></h2>
        <dl>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_CODIGO'); ?></dt>
            <dd class="text-break"><?php echo $visao->escape($item->codigo); ?></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_COLUNA_REGRA'); ?></dt>
            <dd><?php echo RegraNaTela::regra((string) $item->regra); ?></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_TIPO'); ?></dt>
            <dd><?php echo Text::_(ParametroModel::TIPOS[(string) $item->tipo][0] ?? ''); ?></dd>
            <?php if ((int) ($item->renovacao_anual ?? 0) === 1) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_RENOVACAO'); ?></dt>
                <dd><?php echo Text::_('COM_PROMETHEUS_REGRAS_RENOVACAO_ANUAL'); ?></dd>
            <?php endif; ?>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_COLUNA_VALE_HOJE'); ?></dt>
            <dd>
                <?php echo LayoutHelper::render(
                    'valor',
                    [
                        'valor' => $visao->valorDeHoje, 'tipo' => $item->tipo, 'moeda' => $item->moeda,
                        'unidade' => $item->unidade,
                    ],
                    __DIR__
                ); ?>
            </dd>
        </dl>
    </div>
</div>
