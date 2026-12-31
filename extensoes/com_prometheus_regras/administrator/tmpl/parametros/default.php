<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Component\Regras\Administrator\View\RegraNaTela;

/** @var \Prometheus\Component\Regras\Administrator\View\Parametros\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise('core.edit', 'com_prometheus_regras');
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
$ficha      = 'index.php?option=com_prometheus_regras&task=parametro.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_regras/layouts';
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_regras&view=parametros'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <?php $busca = trim((string) $this->state->get('filter.search')); ?>
            <div class="alert alert-info">
                <?php echo $busca === ''
                    ? Text::_('COM_PROMETHEUS_REGRAS_SEM_ITENS')
                    : Text::sprintf('COM_PROMETHEUS_REGRAS_SEM_PARAMETROS_NA_BUSCA', $this->escape($busca)); ?>
            </div>
        <?php else : ?>
            <table class="table" id="parametroList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_REGRAS_PARAMETROS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_PARAMETRO',
                                'a.codigo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_REGRA',
                                'a.regra',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_VALE_HOJE',
                                'valor',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_DESDE',
                                'desde',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_PROXIMA',
                                'proximo_inicio',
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
                    $nome              = Text::_($item->nome);
                    $valor             = [
                        'tipo' => $item->tipo, 'moeda' => $item->moeda, 'unidade' => $item->unidade,
                    ];
                    ?>
                    <tr class="d-block d-md-table-row" data-prometheus-nome="<?php echo $this->escape($nome); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $nome); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'parametros.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($podeEditar && !$bloqueadoPorOutro) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($nome); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($nome); ?>
                            <?php endif; ?>
                            <div class="small text-muted text-break"><?php echo $this->escape($item->codigo); ?></div>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_REGRA'); ?>
                            </span>
                            <?php echo RegraNaTela::regra((string) $item->regra); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_VALE_HOJE'); ?>
                            </span>
                            <?php echo LayoutHelper::render('valor', ['valor' => $item->valor] + $valor, $layouts); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_DESDE'); ?>
                            </span>
                            <?php echo $item->desde
                                ? DataNaTela::diaDoInstante($item->desde)
                                : Text::_('COM_PROMETHEUS_REGRAS_SEM_VALOR'); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_PROXIMA'); ?>
                            </span>
                            <?php if ($item->proximo_inicio) : ?>
                                <?php echo Text::sprintf(
                                    'COM_PROMETHEUS_REGRAS_PROXIMA_VIGENCIA',
                                    LayoutHelper::render('valor', ['valor' => $item->proximo_valor] + $valor, $layouts),
                                    DataNaTela::diaDoInstante($item->proximo_inicio)
                                ); ?>
                            <?php else : ?>
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_SEM_VALOR'); ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
    </div>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
