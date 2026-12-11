<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

/** @var \Prometheus\Component\Configuracao\Administrator\View\Valores\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise('core.edit', 'com_prometheus_configuracao');
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
$ficha      = 'index.php?option=com_prometheus_configuracao&task=valor.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_configuracao/layouts';
$inicio     = (int) $this->pagination->limitstart;

if ($this->reordenar) {
    HTMLHelper::_('draggablelist.draggable');
}

// A ordem enviada ao arrastar é a posição na lista (1, 2, 3…), não a gravada: valores com a mesma ordem também se
// reordenam, e o ValoresController grava cada posição sob o bloqueio de edição.
$urlDaOrdem = 'index.php?option=com_prometheus_configuracao&task=valores.saveOrderAjax&tmpl=component&'
    . Session::getFormToken() . '=1';
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_configuracao&view=valores'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if ($this->dominio === null) : ?>
            <div class="alert alert-warning">
                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_SEM_DOMINIO'); ?>
            </div>
        <?php elseif (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_SEM_ITENS'); ?>
            </div>
        <?php else : ?>
            <?php if ($this->reordenar) : ?>
                <p class="small text-muted"><?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_REORDENAR_DICA'); ?></p>
            <?php endif; ?>
            <table class="table" id="valorList">
                <caption class="visually-hidden">
                    <?php echo $this->escape($this->titulo()); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col" class="w-1 text-center">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                '',
                                'a.ordem',
                                $direcao,
                                $ordem,
                                null,
                                'asc',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_ORDEM',
                                'icon-sort'
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_ROTULO_PT_BR',
                                'a.rotulo_pt_br',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_CODIGO',
                                'a.codigo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_EN_US',
                                'a.rotulo_en_us',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_ES_ES',
                                'a.rotulo_es_es',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_SITUACAO',
                                'a.situacao',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <?php if ($this->reordenar) : ?>
                <tbody class="js-draggable" data-url="<?php echo $urlDaOrdem; ?>" data-direction="asc"
                    data-nested="false">
                <?php else : ?>
                <tbody>
                <?php endif; ?>
                <?php foreach ($this->items as $i => $item) :
                    $bloqueadoPorOutro = $item->checked_out && (int) $item->checked_out !== (int) $usuario->id;
                    $podeDesbloquear   = $usuario->authorise('core.manage', 'com_checkin') || !$bloqueadoPorOutro;
                    $abre              = $podeEditar && $item->situacao === 'ativo' && !$bloqueadoPorOutro;
                    ?>
                    <tr class="d-block d-md-table-row" data-draggable-group="0"
                        data-prometheus-nome="<?php echo $this->escape($item->rotulo_pt_br); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_(
                                'grid.id',
                                $i,
                                $item->id,
                                false,
                                'cid',
                                'cb',
                                $item->rotulo_pt_br
                            ); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-md-center">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_ORDEM'); ?>
                            </span>
                            <?php if ($this->reordenar) : ?>
                                <span class="sortable-handler">
                                    <span class="icon-ellipsis-v" aria-hidden="true"></span>
                                </span>
                                <input type="hidden" name="order[]" value="<?php echo $inicio + $i + 1; ?>">
                            <?php else : ?>
                                <?php echo (int) $item->ordem; ?>
                            <?php endif; ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'valores.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($item->rotulo_pt_br); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($item->rotulo_pt_br); ?>
                            <?php endif; ?>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_CODIGO'); ?>
                            </span>
                            <code><?php echo $this->escape($item->codigo); ?></code>
                            <?php if ($item->protegido) : ?>
                                <span class="badge bg-info">
                                    <span class="icon-lock" aria-hidden="true"></span>
                                    <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_PROTEGIDO'); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_EN_US'); ?>
                            </span>
                            <?php echo $this->escape((string) $item->rotulo_en_us); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_ES_ES'); ?>
                            </span>
                            <?php echo $this->escape((string) $item->rotulo_es_es); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_SITUACAO'); ?>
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
    <input type="hidden" name="dominio_id" value="<?php echo (int) ($this->dominio->id ?? 0); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
