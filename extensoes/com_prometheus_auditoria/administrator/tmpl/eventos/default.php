<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Component\Auditoria\Administrator\Model\Rotulos;

/** @var \Prometheus\Component\Auditoria\Administrator\View\Eventos\HtmlView $this */

// Só leitura: sem caixa de marcar, sem excluir. Todo texto que veio de quem usa o sistema sai escapado. No celular,
// cada linha vira um cartão.
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_auditoria&view=eventos'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_AUDITORIA_SEM_EVENTOS'); ?></div>
        <?php else : ?>
            <table class="table" id="eventoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_EVENTOS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_QUANDO',
                                'a.criado',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_QUEM',
                                'quem',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_ACAO',
                                'a.acao',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_AUDITORIA_COLUNA_REGISTRO',
                                'a.contexto',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $item) : ?>
                    <?php $detalhe = 'index.php?option=com_prometheus_auditoria&view=evento&id=' . (int) $item->id; ?>
                    <tr class="d-block d-md-table-row">
                        <th scope="row" class="d-block d-md-table-cell">
                            <a href="<?php echo Route::_($detalhe); ?>">
                                <?php echo DataNaTela::comHora($item->criado); ?>
                            </a>
                        </th>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_QUEM'); ?>
                            </span>
                            <?php echo $this->escape(Rotulos::quem($item->quem, (int) $item->usuario_id)); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_ACAO'); ?>
                            </span>
                            <?php echo $this->escape(Rotulos::acaoDoEvento($item)); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_REGISTRO'); ?>
                            </span>
                            <?php echo $this->escape(Rotulos::registro($item->contexto, (int) $item->registro_id)); ?>
                            <?php if ((string) $item->motivo !== '') : ?>
                                <div class="small text-muted">
                                    <?php echo Text::sprintf(
                                        'COM_PROMETHEUS_AUDITORIA_MOTIVO_N',
                                        $this->escape($item->motivo)
                                    ); ?>
                                </div>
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
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
