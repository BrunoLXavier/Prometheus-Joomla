<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\Extension\Mascara;
use Prometheus\Component\Empresas\Administrator\View\Rotulos;

/** @var \Prometheus\Component\Empresas\Administrator\View\Empresas\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor. A unidade
// vem logo abaixo da matriz da raiz, recuada (RF-ORG-002).
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise('core.edit', 'com_prometheus_empresas');
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
$ficha      = 'index.php?option=com_prometheus_empresas&task=empresa.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_empresas/layouts';
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_empresas&view=empresas'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_SEM_ITENS'); ?>
            </div>
        <?php else : ?>
            <table class="table" id="empresaList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_EMPRESAS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_COLUNA_EMPRESA',
                                'nome',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_CNPJ_LABEL',
                                'a.cnpj',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_SIGLA_LABEL',
                                'sigla',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_UF_LABEL',
                                'a.uf',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_PORTE_LABEL',
                                'a.porte',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_EMPRESAS_CAMPO_SEGMENTO_LABEL',
                                'segmento',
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
                    $soba              = $item->matriz_id !== null;
                    $papel             = $item->ordem === EmpresasComponent::ORDEM_DA_MATRIZ
                        ? Text::_('COM_PROMETHEUS_EMPRESAS_MATRIZ')
                        : Text::_('COM_PROMETHEUS_EMPRESAS_UNIDADE');
                    $detalhe           = $item->nome_fantasia !== '' ? $papel . ' · ' . $item->nome_fantasia : $papel;
                    ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($item->razao_social); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_(
                                'grid.id',
                                $i,
                                $item->id,
                                false,
                                'cid',
                                'cb',
                                $item->razao_social
                            ); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell<?php echo $soba ? ' ps-4' : ''; ?>">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'empresas.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($soba) : ?>
                                <span class="icon-arrow-right" aria-hidden="true"></span>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($item->razao_social); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($item->razao_social); ?>
                            <?php endif; ?>
                            <div class="small text-muted"><?php echo $this->escape($detalhe); ?></div>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_CNPJ_LABEL'); ?>
                            </span>
                            <?php echo $this->escape(Mascara::cnpj($item->cnpj)); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_SIGLA_LABEL'); ?>
                            </span>
                            <?php echo $this->escape((string) $item->sigla); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_UF_LABEL'); ?>
                            </span>
                            <?php echo $this->escape(Rotulos::de('uf', $item->uf)); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_PORTE_LABEL'); ?>
                            </span>
                            <?php echo $this->escape(Rotulos::de('porte', $item->porte)); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_SEGMENTO_LABEL'); ?>
                            </span>
                            <?php echo $this->escape(
                                Rotulos::de('segmento_cnae', $item->segmento)
                                    ?: Text::_('COM_PROMETHEUS_EMPRESAS_SEM_VALOR')
                            ); ?>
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
