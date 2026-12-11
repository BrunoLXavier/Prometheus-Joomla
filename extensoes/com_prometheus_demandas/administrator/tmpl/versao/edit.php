<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Router\Route;

/**
 * O rascunho: as perguntas, cada uma com as opções (sigla, texto, ajuda e os pontos em cada dimensão).
 *
 * @var \Prometheus\Component\Demandas\Administrator\View\Versao\HtmlView $this
 */
$acao = Route::_('index.php?option=com_prometheus_demandas&view=versao&layout=edit&id=' . $this->id);
?>
<form action="<?php echo $acao; ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <div class="main-card p-3">
        <?php echo $this->form->renderField('perguntas'); ?>
    </div>
    <?php echo $this->form->renderControlFields(); ?>
</form>
