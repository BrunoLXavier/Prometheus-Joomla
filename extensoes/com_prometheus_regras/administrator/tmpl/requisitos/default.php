<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Biblioteca\Joomla\Tela\SimNao;
use Prometheus\Component\Regras\Administrator\Model\RotuloDoRequisito;

/** @var \Prometheus\Component\Regras\Administrator\View\Requisitos\HtmlView $this */

// No celular cada linha vira um cartão. Requisito de componente desligado não vale (RF-TEM-003): aparece com aviso.
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise('core.edit', 'com_prometheus_regras');
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
$ficha      = 'index.php?option=com_prometheus_regras&task=requisito.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_regras/layouts';
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_regras&view=requisitos'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_REGRAS_SEM_REQUISITOS'); ?></div>
        <?php else : ?>
            <table class="table" id="requisitoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_REGRAS_REQUISITOS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_REQUISITO',
                                'a.codigo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_TRANSICAO',
                                'a.transicao_id',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_CONFERIDO_POR',
                                'a.componente',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_DISPENSAVEL_POR',
                                'grupo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_DISPENSAVEL_PELA_TRILHA',
                                'a.dispensavel_pela_trilha',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_REGRAS_COLUNA_SITUACAO',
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
                    $desligado         = !ComponentHelper::isEnabled((string) $item->componente);
                    $chave             = RotuloDoRequisito::chave(
                        (string) $item->codigo,
                        (string) $item->componente
                    );
                    $nome              = $chave === '' ? (string) $item->codigo : Text::_($chave);
                    ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($nome); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $nome); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell text-break">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'requisitos.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($nome); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($nome); ?>
                            <?php endif; ?>
                            <?php echo $chave === '' ? '' : Dica::html($chave); ?>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_TRANSICAO'); ?>
                            </span>
                            <?php echo $this->escape(
                                $this->transicoes[(int) $item->transicao_id]
                                ?? Text::sprintf('COM_PROMETHEUS_REGRAS_TRANSICAO_REMOVIDA', (int) $item->transicao_id)
                            ); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_CONFERIDO_POR'); ?>
                            </span>
                            <?php echo $this->escape($this->componentes[$item->componente] ?? $item->componente); ?>
                            <?php if ($desligado) : ?>
                                <span class="badge bg-warning text-dark">
                                    <?php echo Text::_('COM_PROMETHEUS_REGRAS_COMPONENTE_DESLIGADO'); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_DISPENSAVEL_POR'); ?>
                            </span>
                            <?php echo $item->grupo
                                ? $this->escape($item->grupo)
                                : Text::_('COM_PROMETHEUS_REGRAS_NINGUEM'); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_DISPENSAVEL_PELA_TRILHA'); ?>
                            </span>
                            <?php echo SimNao::texto((bool) $item->dispensavel_pela_trilha); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_SITUACAO'); ?>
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
