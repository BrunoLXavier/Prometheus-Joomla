<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * Janela "Dispensar requisito" (mockup): o título (no botão que a abre) traz o requisito; o texto diz até quando a
 * dispensa vale e o motivo se escreve abaixo; Confirmar grava a dispensa e fecha a janela, Cancelar só a fecha. Na
 * recusa (também a do motivo vazio, que o botão deixa ir ao servidor, sem a validação do navegador), o motivo
 * digitado volta.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$this->getDocument()->getWebAssetManager()->useScript('form.validate');
$acao = 'index.php?option=com_prometheus_prospeccoes&task=prospeccao.dispensar&id=' . $this->prospeccao['id'];
$cancelar = Route::_($this->pagina('fechar') . '&tmpl=component', false);
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="adminForm" class="form-validate p-3">
    <p class="small">
        <?php echo $this->escape(Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_DISPENSAR_TEXTO',
            $this->prospeccao['identificacao'],
            (string) $this->requisito['proximo'],
            Rotulos::status($this->prospeccao['status'])
        )); ?>
    </p>
    <?php echo $this->form?->renderFieldset('dispensa'); ?>
    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary" formnovalidate>
            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_DISPENSAR'); ?>
        </button>
        <a class="btn btn-secondary" href="<?php echo $this->escape($cancelar); ?>">
            <?php echo Text::_('JCANCEL'); ?>
        </a>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
