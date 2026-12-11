<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Janela "Preencher" (mockup): os campos de uma seção da prospecção. Salvar grava e volta à ficha; Cancelar devolve o
 * bloqueio sem gravar. Em edição por outra pessoa, só para leitura e sem Salvar. Na apresentação, quando as
 * percepções foram gravadas, com a marca de atraso.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao\HtmlView $this
 */
$acao = 'index.php?option=com_prometheus_prospeccoes&view=prospeccao&layout=secao&tmpl=component&secao='
    . $this->secao . '&id=' . (int) $this->item->id;
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate p-3">
    <?php echo $this->form->renderFieldset($this->secao); ?>
    <?php if ($this->percepcoesGravadas !== '') : ?>
        <p class="small"><?php echo $this->percepcoesGravadas; ?></p>
    <?php endif; ?>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!$this->soLeitura) : ?>
            <button type="submit" class="btn btn-primary" name="task" value="prospeccao.save">
                <?php echo Text::_('JSAVE'); ?>
            </button>
        <?php endif; ?>
        <button type="submit" class="btn btn-secondary" name="task" value="prospeccao.cancel" formnovalidate>
            <?php echo Text::_('JCANCEL'); ?>
        </button>
    </div>
    <?php echo $this->form->getInput('id'); ?>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
