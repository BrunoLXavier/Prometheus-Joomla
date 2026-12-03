<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Prometheus\Component\Poc\Administrator\View\Item\HtmlView $this */

$this->getDocument()->getWebAssetManager()
    ->useScript('keepalive')
    ->useScript('form.validate');
?>
<?php $acao = 'index.php?option=com_prometheus_poc&layout=edit&id=' . (int) $this->item->id; ?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <div class="main-card">
        <?php echo HTMLHelper::_(
            'uitab.startTabSet',
            'fichaAbas',
            ['active' => 'dados', 'recall' => true, 'breakpoint' => 768]
        ); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', 'dados', Text::_('COM_PROMETHEUS_POC_ABA_DADOS')); ?>
        <div class="row">
            <div class="col-lg-9">
                <?php echo $this->form->renderField('titulo'); ?>
            </div>
            <div class="col-lg-3">
                <?php echo $this->form->renderField('transition'); ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php foreach ($this->abas as $aba) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba->chave, Text::_($aba->titulo)); ?>
            <?php // O addTab escapa o título; a chave só aceita [a-z0-9_] e o HTML vem escapado pela extensão dona. ?>
            <?php echo $aba->html; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>
    <?php echo $this->form->renderField('id'); ?>
    <?php echo $this->form->renderControlFields(); ?>
</form>
