<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\View\Rotulos;

/** @var \Prometheus\Component\Empresas\Administrator\View\Contratos\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise(EmpresasComponent::ACAO_DO_CONTRATO, EmpresasComponent::OPCAO);
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
$ficha      = 'index.php?option=com_prometheus_empresas&task=contrato.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_empresas/layouts';
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_empresas&view=contratos'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_SEM_ITENS'); ?>
            </div>
        <?php else : ?>
            <table class="table" id="contratoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CONTRATOS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_NUMERO_LABEL',
                                'a.numero',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_COLUNA_EMPRESA',
                                'e.razao_social',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_DATA_LABEL',
                                'a.data',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_NATUREZA_LABEL',
                                'a.natureza',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_ORIGEM_LABEL',
                                'a.origem',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_COLUNA_SITUACAO',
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
                    // Só leitura, sem bloqueio de edição, o inativo (decisão 1B) e todo registro para quem não edita.
                    $abre              = !$podeEditar || $item->situacao !== 'ativo' || !$bloqueadoPorOutro;
                    $sigla             = $item->sigla ? ' (' . $item->sigla . ')' : '';
                    ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($item->numero); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->numero); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'contratos.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($item->numero); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($item->numero); ?>
                            <?php endif; ?>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_COLUNA_EMPRESA'); ?>
                            </span>
                            <?php echo Referencia::link([
                                'nome'  => $item->empresa . $sigla,
                                'opcao' => 'com_prometheus_empresas',
                                'ficha' => 'empresa',
                                'id'    => (int) $item->empresa_id,
                            ]); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_DATA_LABEL'); ?>
                            </span>
                            <?php echo DataNaTela::paraTela((string) $item->data); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_NATUREZA_LABEL'); ?>
                            </span>
                            <?php echo $this->escape(Rotulos::de('natureza_servico', $item->natureza)); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_ORIGEM_LABEL'); ?>
                            </span>
                            <?php echo $this->escape(Rotulos::de('origem_contrato', $item->origem)); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_COLUNA_SITUACAO'); ?>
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
