<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Janela "Valor da prospecção" (mockup): o Valor não se digita (RN-76); a janela mostra a origem, as duas faixas da
 * estimativa rápida convertidas na moeda base e a conta. Sem as duas faixas, "a calcular".
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$solucao  = $this->solucao ?? ['valor' => '', 'minima' => '', 'maxima' => '', 'base' => ''];
$calcular = Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_A_CALCULAR');
// Rótulo => valor, já escapado.
$linhas   = [
    'COM_PROMETHEUS_PROSPECCOES_CAMPO_VALOR_LABEL' => $this->escape($solucao['valor'] ?: $calcular),
    'COM_PROMETHEUS_PROSPECCOES_VALOR_ORIGEM'      => Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_PONTO_MEDIO'),
    'COM_PROMETHEUS_PROSPECCOES_VALOR_CONTA'       => $solucao['valor'] === '' ? $calcular : $this->escape(
        Text::sprintf('COM_PROMETHEUS_PROSPECCOES_VALOR_CONTA_VALOR', $solucao['minima'], $solucao['maxima'])
    ),
    'COM_PROMETHEUS_PROSPECCOES_VALOR_MOEDA'       => $this->escape(
        Text::sprintf('COM_PROMETHEUS_PROSPECCOES_VALOR_MOEDA_BASE', $solucao['base'])
    ),
];
?>
<div class="p-3">
    <dl class="row mb-3">
        <?php foreach ($linhas as $rotulo => $valorEmHtml) : ?>
            <dt class="col-12 col-md-4"><?php echo Text::_($rotulo) . Dica::html($rotulo); ?></dt>
            <dd class="col-12 col-md-8"><?php echo $valorEmHtml; ?></dd>
        <?php endforeach; ?>
    </dl>
    <p class="small text-body-secondary mb-0">
        <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_FONTE_FUTURA'); ?>
    </p>
</div>
