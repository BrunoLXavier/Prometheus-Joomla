<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Layout\LayoutHelper;

/**
 * Janela da etapa já feita (mockup "Janela: etapa já feita"): o que se registrou nela, só para leitura.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
?>
<div class="p-3">
    <?php echo LayoutHelper::render('dados', [
        'dados'  => $this->dados,
        'secoes' => $this->secoes,
        'editar' => '',
    ], JPATH_ADMINISTRATOR . '/components/com_prometheus_prospeccoes/layouts'); ?>
</div>
