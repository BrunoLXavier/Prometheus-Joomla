<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Fila esgotada, na janela (mockup "Fila esgotada"): a decisão da gestão e a justificativa, registradas como exceção.
 * O botão não usa a validação do navegador: o vazio volta do servidor com a mensagem do campo e o digitado.
 *
 * @var \Prometheus\Component\Delegacao\Administrator\View\Delegar\HtmlView $this
 */
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_delegacao&tmpl=component'); ?>" method="post"
    name="adminForm" id="adminForm" class="form-validate p-3">
    <p class="small text-body-secondary"><?php echo Text::_('COM_PROMETHEUS_DELEGACAO_ESGOTADA_EXPLICACAO'); ?></p>
    <?php echo $this->form->renderField('decisao'); ?>
    <?php echo $this->form->renderField('justificativa'); ?>
    <input type="hidden" name="prospeccao" value="<?php echo (int) $this->prospeccao['id']; ?>">
    <input type="hidden" name="area" value="<?php echo $this->escape($this->area); ?>">
    <input type="hidden" name="tipo" value="<?php echo $this->escape($this->tipo); ?>">
    <input type="hidden" name="task" value="delegacao.esgotada">
    <?php echo HTMLHelper::_('form.token'); ?>
    <button type="submit" class="btn btn-primary" formnovalidate>
        <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_REGISTRAR_EXCECAO'); ?>
    </button>
</form>
