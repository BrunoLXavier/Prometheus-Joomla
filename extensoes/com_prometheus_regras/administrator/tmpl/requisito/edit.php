<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Prometheus\Component\Regras\Administrator\View\Requisito\HtmlView $this */

$acao = Route::_('index.php?option=com_prometheus_regras&view=requisito&layout=edit&id=' . (int) $this->item->id);
?>
<form action="<?php echo $acao; ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <div class="main-card">
        <?php echo HTMLHelper::_(
            'uitab.startTabSet',
            'fichaAbas',
            ['active' => 'dados', 'recall' => true, 'breakpoint' => 768]
        ); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', 'dados', Text::_('COM_PROMETHEUS_REGRAS_ABA_DADOS')); ?>
        <?php echo $this->form->renderFieldset('dados'); ?>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php foreach ($this->abas as $aba) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba->chave, Text::_($aba->titulo)); ?>
            <?php // O addTab escapa o título; a chave só aceita [a-z0-9_] e o HTML vem escapado pela extensão dona. ?>
            <?php echo $aba->html; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>
    <?php echo $this->form->renderControlFields(); ?>
</form>
