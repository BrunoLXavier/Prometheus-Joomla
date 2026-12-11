<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

/** @var \Prometheus\Component\Auditoria\Administrator\View\Bloqueios\HtmlView $this */

// Datas gravadas em UTC, exibidas no fuso de quem vê. No celular, cada linha vira um cartão.
$formato = Text::_('DATE_FORMAT_LC5');
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_auditoria&view=bloqueios'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if ($this->itens === []) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_AUDITORIA_SEM_BLOQUEIOS'); ?></div>
        <?php else : ?>
            <table class="table" id="bloqueioList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_BLOQUEIOS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <?php if ($this->podeEncerrar) : ?>
                            <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <?php endif; ?>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_REGISTRO',
                                'nome',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_COM',
                                'quem',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_DESDE',
                                'desde',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_ULTIMO_SINAL',
                                'ultimo_sinal',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->itens as $i => $item) : ?>
                    <?php $restam = $item->restam; ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($item->nome); ?>">
                        <?php if ($this->podeEncerrar) : ?>
                            <td class="d-block d-md-table-cell text-md-center">
                                <?php echo HTMLHelper::_(
                                    'grid.id',
                                    $i,
                                    $item->chave,
                                    false,
                                    'cid',
                                    'cb',
                                    $item->nome
                                ); ?>
                            </td>
                        <?php endif; ?>
                        <th scope="row" class="d-block d-md-table-cell text-break">
                            <?php echo $this->escape($item->nome); ?>
                        </th>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_COM'); ?>
                            </span>
                            <?php echo $this->escape($item->quem ?? Text::sprintf(
                                'COM_PROMETHEUS_AUDITORIA_USUARIO_N',
                                (int) $item->usuario_id
                            )); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_DESDE'); ?>
                            </span>
                            <?php echo $item->desde !== null
                                ? HTMLHelper::_('date', $item->desde, $formato)
                                : Text::_('COM_PROMETHEUS_AUDITORIA_DESDE_DESCONHECIDO'); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_ULTIMO_SINAL'); ?>
                            </span>
                            <?php if ($item->ultimo_sinal === null) : ?>
                                <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_SEM_SINAL'); ?>
                            <?php else : ?>
                                <?php echo HTMLHelper::_('date', $item->ultimo_sinal, $formato); ?>
                            <?php endif; ?>
                            <?php if ($restam !== null && $restam > 0) : ?>
                                <span class="badge bg-warning text-dark">
                                    <?php echo Text::sprintf(
                                        'COM_PROMETHEUS_AUDITORIA_EXPIRA_EM_N_MINUTOS',
                                        $restam
                                    ); ?>
                                </span>
                            <?php elseif ($restam !== null) : ?>
                                <span class="badge bg-secondary">
                                    <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_EXPIRADO'); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
    <?php if ($this->podeEncerrar) : ?>
        <?php echo DialogoDeMotivo::html(); ?>
    <?php endif; ?>
</form>
