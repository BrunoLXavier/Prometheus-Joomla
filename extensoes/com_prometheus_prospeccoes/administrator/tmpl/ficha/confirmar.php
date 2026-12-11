<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * Janela de confirmação da mudança para um status final (mockup "Não aderente"): o aviso de que a prospecção não muda
 * mais; Mudar faz a transição do quadro e fecha a janela, Cancelar só a fecha.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$acao     = 'index.php?option=com_prometheus_prospeccoes&task=prospeccao.mudarStatus&tmpl=component&id='
    . $this->prospeccao['id'];
$cancelar = Route::_($this->pagina('fechar') . '&tmpl=component', false);
$status   = Rotulos::status($this->transicao['para']);
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="adminForm" class="p-3">
    <p class="fw-bold">
        <?php echo Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_CONFIRMAR_PERGUNTA',
            $this->escape($this->prospeccao['identificacao']),
            $this->escape($status)
        ); ?>
    </p>
    <div class="alert alert-warning" role="note">
        <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_CONFIRMAR_AVISO'); ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-danger" name="transicao" value="<?php echo $this->transicao['id']; ?>">
            <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_MUDAR_PARA', $this->escape($status)); ?>
        </button>
        <a class="btn btn-secondary" href="<?php echo $this->escape($cancelar); ?>">
            <?php echo Text::_('JCANCEL'); ?>
        </a>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
