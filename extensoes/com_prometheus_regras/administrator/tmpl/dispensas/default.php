<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;

/** @var \Prometheus\Component\Regras\Administrator\View\Dispensas\HtmlView $this */

// Só leitura. No celular cada linha vira um cartão.
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
$formato = Text::_('DATE_FORMAT_LC5');
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_regras&view=dispensas'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_REGRAS_SEM_DISPENSAS'); ?></div>
        <?php else : ?>
            <table class="table" id="dispensaList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_REGRAS_DISPENSAS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_QUANDO',
                                'a.created',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_REQUISITO',
                                'r.codigo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_REGISTRO',
                                'a.contexto',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_QUEM',
                                'quem',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_MOTIVO',
                                'a.motivo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $item) : ?>
                    <tr class="d-block d-md-table-row">
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php echo HTMLHelper::_('date', $item->created, $formato); ?>
                        </th>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_REQUISITO'); ?>
                            </span>
                            <?php echo Referencia::link([
                                'nome'  => $item->requisito,
                                'opcao' => 'com_prometheus_regras',
                                'ficha' => 'requisito',
                                'id'    => (int) $item->requisito_id,
                            ]); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_REGISTRO'); ?>
                            </span>
                            <?php echo Text::sprintf(
                                'COM_PROMETHEUS_REGRAS_REGISTRO_DISPENSADO',
                                $this->escape($item->contexto),
                                (int) $item->registro_id
                            ); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_QUEM'); ?>
                            </span>
                            <?php echo $this->escape((string) $item->quem); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_MOTIVO'); ?>
                            </span>
                            <?php echo $this->escape($item->motivo); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
