<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Janela "Transição fora do quadro" (mockup), só da Coordenação: o novo status e o motivo, que vão ao histórico;
 * Confirmar muda o status e fecha a janela, Cancelar só a fecha. O botão não usa a validação do navegador: o motivo
 * vazio volta do servidor com "Informe o motivo." e o status escolhido.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$ativos = $this->getDocument()->getWebAssetManager();
$ativos->getRegistry()->addExtensionRegistryFile('com_prometheus_prospeccoes');
$ativos->useScript('form.validate')->useScript('com_prometheus_prospeccoes.apresentacao');
$acao = 'index.php?option=com_prometheus_prospeccoes&task=prospeccao.foraDoQuadro&id=' . $this->prospeccao['id'];
$cancelar = Route::_($this->pagina('fechar') . '&tmpl=component', false);
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="adminForm" class="form-validate p-3">
    <div class="alert alert-warning" role="note">
        <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_EXCECAO_AVISO'); ?>
    </div>
    <?php echo $this->form?->renderFieldset('excecao'); ?>
    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary" formnovalidate>
            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_FORA_DO_QUADRO'); ?>
        </button>
        <a class="btn btn-secondary" href="<?php echo $this->escape($cancelar); ?>">
            <?php echo Text::_('JCANCEL'); ?>
        </a>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
