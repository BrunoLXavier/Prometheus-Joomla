<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

/**
 * Filas por área (mockup "Filas por área"): a área, uma aba por fila com o tamanho, a fila só para leitura e
 * "Reordenar" para quem pode. Na reserva de outra pessoa, a aba diz quem a reordena.
 *
 * @var \Prometheus\Component\Colaboradores\Administrator\View\Filas\HtmlView $this
 */
$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_colaboradores/layouts';
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_colaboradores&view=filas'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card p-3">
        <div class="row">
            <div class="col-12 col-md-6"><?php echo $this->filterForm?->renderField('area', 'filter'); ?></div>
        </div>
        <?php echo HTMLHelper::_(
            'uitab.startTabSet',
            'filasAbas',
            ['active' => 'conducao', 'recall' => true, 'breakpoint' => 768]
        ); ?>
        <?php foreach (ColaboradoresComponent::TIPOS_DE_FILA as $tipo => $rotulo) :
            $fila = $this->items[$tipo] ?? null;
            ?>
            <?php echo HTMLHelper::_(
                'uitab.addTab',
                'filasAbas',
                $tipo,
                Text::sprintf('COM_PROMETHEUS_COLABORADORES_ABA_FILA', Text::_($rotulo), count($fila->membros ?? []))
            ); ?>
            <?php echo LayoutHelper::render('fila', [
                'fila'          => $fila,
                'usuario'       => (int) $this->getCurrentUser()->id,
                'podeEditar'    => $this->podeEditar,
                'podeReordenar' => $this->podeReordenar,
            ], $layouts); ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
        <p class="small text-body-secondary"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_FILAS_AJUDA'); ?></p>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
