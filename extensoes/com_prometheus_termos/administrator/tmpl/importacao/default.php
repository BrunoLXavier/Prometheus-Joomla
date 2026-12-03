<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Prometheus\Component\Termos\Administrator\View\Importacao\HtmlView $this */

$acao   = Route::_('index.php?option=com_prometheus_termos&view=importacao');
$previa = $this->previa;
?>
<div class="row">
    <?php if ($this->podeExportar) : ?>
        <div class="col-lg-6 mb-3">
            <form action="<?php echo $acao; ?>" method="post" name="formExportar" id="formExportar">
                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title h4"><?php echo Text::_('COM_PROMETHEUS_TERMOS_EXPORTAR'); ?></h2>
                        <p><?php echo Text::_('COM_PROMETHEUS_TERMOS_EXPORTAR_DESC'); ?></p>
                        <?php echo $this->form->renderFieldset('exportar'); ?>
                        <button class="btn btn-primary" type="submit">
                            <span class="icon-download" aria-hidden="true"></span>
                            <?php echo Text::_('COM_PROMETHEUS_TERMOS_BAIXAR_ARQUIVOS'); ?>
                        </button>
                    </div>
                </div>
                <input type="hidden" name="task" value="importacao.exportar">
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        </div>
    <?php endif; ?>
    <?php if ($this->podeImportar) : ?>
        <div class="col-lg-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title h4"><?php echo Text::_('COM_PROMETHEUS_TERMOS_IMPORTAR'); ?></h2>
                    <p><?php echo Text::_('COM_PROMETHEUS_TERMOS_IMPORTAR_DESC'); ?></p>
                    <?php if ($previa === null) : ?>
                        <form action="<?php echo $acao; ?>" method="post" name="formImportar" id="formImportar"
                            enctype="multipart/form-data">
                            <?php echo $this->form->renderFieldset('importar'); ?>
                            <button class="btn btn-primary" type="submit">
                                <span class="icon-eye" aria-hidden="true"></span>
                                <?php echo Text::_('COM_PROMETHEUS_TERMOS_VER_PREVIA'); ?>
                            </button>
                            <input type="hidden" name="task" value="importacao.previa">
                            <?php echo HTMLHelper::_('form.token'); ?>
                        </form>
                    <?php else : ?>
                        <?php echo $this->loadTemplate('previa'); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
