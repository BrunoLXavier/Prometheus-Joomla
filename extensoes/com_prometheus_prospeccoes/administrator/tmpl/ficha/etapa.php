<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * Janela da etapa já feita (mockup "Janela: etapa já feita"): quando e por quem a prospecção saiu dela e o que se
 * registrou nela, só para leitura.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
?>
<div class="p-3">
    <?php $saida = $this->saida($this->etapa, Rotulos::etapa($this->etapa)); ?>
    <?php if ($saida !== '') : ?>
        <p class="small"><?php echo $this->escape($saida); ?></p>
    <?php endif; ?>
    <?php echo LayoutHelper::render('dados', [
        'dados'  => $this->dados,
        'secoes' => $this->secoes,
        'editar' => '',
    ], JPATH_ADMINISTRATOR . '/components/com_prometheus_prospeccoes/layouts'); ?>
</div>
