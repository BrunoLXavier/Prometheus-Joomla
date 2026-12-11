<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Janela "Dispensar requisito" (mockup): o requisito pendente e o motivo; Confirmar grava a dispensa e fecha a
 * janela, Cancelar só a fecha.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$this->getDocument()->getWebAssetManager()->useScript('form.validate');
$acao = 'index.php?option=com_prometheus_prospeccoes&task=prospeccao.dispensar&id=' . $this->prospeccao['id'];
$cancelar = Route::_($this->pagina('fechar') . '&tmpl=component', false);
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="adminForm" class="form-validate p-3">
    <p class="fw-bold"><?php echo $this->escape((string) $this->requisito['descricao']); ?></p>
    <?php echo $this->form?->renderFieldset('dispensa'); ?>
    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">
            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_DISPENSAR'); ?>
        </button>
        <a class="btn btn-secondary" href="<?php echo $this->escape($cancelar); ?>">
            <?php echo Text::_('JCANCEL'); ?>
        </a>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
