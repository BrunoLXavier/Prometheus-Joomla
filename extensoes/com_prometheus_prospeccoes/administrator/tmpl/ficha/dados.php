<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Layout\LayoutHelper;

/**
 * Janela "Dados da prospecção" (mockup): seção por seção, só para leitura, com o Editar de cada uma para quem edita;
 * na prospecção encerrada, só o das Observações. Na Aceita, a mensagem de travamento vem no alto (RN-72).
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
?>
<div class="p-3">
    <?php if ($this->naAceita()) : ?>
        <?php echo LayoutHelper::render(
            'travada',
            [],
            JPATH_ADMINISTRATOR . '/components/com_prometheus_prospeccoes/layouts'
        ); ?>
    <?php endif; ?>
    <?php echo LayoutHelper::render('dados', [
        'dados'     => $this->dados,
        'secoes'    => $this->secoes,
        'editaveis' => $this->editaveis(),
        'editar'    => $this->edita ? 'index.php?option=com_prometheus_prospeccoes&task=prospeccao.edit'
            . '&layout=secao&id=' . $this->prospeccao['id'] : '',
    ], JPATH_ADMINISTRATOR . '/components/com_prometheus_prospeccoes/layouts'); ?>
</div>
