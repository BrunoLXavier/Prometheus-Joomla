<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

/** @var \Prometheus\Component\Termos\Administrator\View\Termos\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise('core.edit', 'com_prometheus_termos');
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
$ficha      = 'index.php?option=com_prometheus_termos&task=termo.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_termos/layouts';
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_termos&view=termos'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_PROMETHEUS_TERMOS_SEM_ITENS'); ?>
            </div>
        <?php else : ?>
            <table class="table" id="termoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_TERMOS_DICIONARIO_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_TERMO',
                                'a.termo_pt_br',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_CODIGO',
                                'a.codigo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_SINONIMOS',
                                'sinonimos',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_SITUACAO',
                                'a.situacao',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $bloqueadoPorOutro = $item->checked_out && (int) $item->checked_out !== (int) $usuario->id;
                    $podeDesbloquear   = $usuario->authorise('core.manage', 'com_checkin') || !$bloqueadoPorOutro;
                    $abre              = $podeEditar && $item->situacao === 'ativo' && !$bloqueadoPorOutro;
                    ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($item->termo_pt_br); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_(
                                'grid.id',
                                $i,
                                $item->id,
                                false,
                                'cid',
                                'cb',
                                $item->termo_pt_br
                            ); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'termos.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($item->termo_pt_br); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($item->termo_pt_br); ?>
                            <?php endif; ?>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_TERMOS_COLUNA_CODIGO'); ?>
                            </span>
                            <code><?php echo $this->escape($item->codigo); ?></code>
                        </td>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_TERMOS_COLUNA_SINONIMOS'); ?>
                            </span>
                            <?php echo $this->escape((string) $item->sinonimos); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_TERMOS_COLUNA_SITUACAO'); ?>
                            </span>
                            <?php echo LayoutHelper::render('situacao', ['situacao' => $item->situacao], $layouts); ?>
                        </td>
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
