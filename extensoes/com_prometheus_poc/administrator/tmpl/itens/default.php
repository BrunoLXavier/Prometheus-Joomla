<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/** @var \Prometheus\Component\Poc\Administrator\View\Itens\HtmlView $this */

$usuario = $this->getCurrentUser();
$ficha   = 'index.php?option=com_prometheus_poc&task=item.edit&id=';
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_poc&view=itens'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php if ($this->filterForm) : ?>
            <div class="p-3">
                <?php echo $this->filterForm->renderField('situacao', 'filter'); ?>
            </div>
        <?php endif; ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_PROMETHEUS_POC_SEM_ITENS'); ?>
            </div>
        <?php else : ?>
            <table class="table" id="itemList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_POC_ITENS_TITULO'); ?>
                </caption>
                <thead>
                    <tr>
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_POC_CAMPO_TITULO_LABEL'); ?></th>
                        <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_POC_CAMPO_STATUS_LABEL'); ?></th>
                        <th scope="col" class="w-5 d-none d-md-table-cell">
                            <?php echo Dica::coluna('JGRID_HEADING_ID'); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $bloqueadoPorOutro = $item->checked_out && (int) $item->checked_out !== (int) $usuario->id;
                    $podeDesbloquear   = $usuario->authorise('core.manage', 'com_checkin') || !$bloqueadoPorOutro;
                    ?>
                    <tr data-prometheus-nome="<?php echo $this->escape($item->titulo); ?>">
                        <td class="text-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->titulo); ?>
                        </td>
                        <th scope="row">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'itens.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($bloqueadoPorOutro) : ?>
                                <?php echo $this->escape($item->titulo); ?>
                            <?php else : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($item->titulo); ?>
                                </a>
                            <?php endif; ?>
                        </th>
                        <td><?php echo $this->escape(Text::_((string) $item->estagio)); ?></td>
                        <td class="d-none d-md-table-cell"><?php echo (int) $item->id; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
    </div>
    <?php echo DialogoDeMotivo::html(); ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
