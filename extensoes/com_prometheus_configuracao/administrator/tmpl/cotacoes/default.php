<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Configuracao\Administrator\Model\CotacaoModel;

/** @var \Prometheus\Component\Configuracao\Administrator\View\Cotacoes\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$usuario = $this->getCurrentUser();
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
$ficha   = 'index.php?option=com_prometheus_configuracao&task=cotacao.edit&id=';
$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_configuracao/layouts';
$valorEm = $this->base === ''
    ? Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_VALOR_NA_BASE')
    : Text::sprintf('COM_PROMETHEUS_CONFIGURACAO_COLUNA_VALOR_EM', $this->escape($this->base));
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_configuracao&view=cotacoes'); ?>"
    method="post" name="adminForm" id="adminForm">
    <?php if ($this->mantemCadastro) : ?>
        <?php echo LayoutHelper::render('abas-moedas', ['ativa' => 'cotacoes'], $layouts); ?>
    <?php endif; ?>
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_SEM_ITENS'); ?>
            </div>
        <?php else : ?>
            <table class="table" id="cotacaoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_ABA_COTACOES'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_MOEDA',
                                'a.moeda',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_DATA',
                                'a.data',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col" class="text-md-end">
                            <?php // O título muda com a moeda base: o ícone vem da chave fixa da coluna. ?>
                            <?php echo HTMLHelper::_('searchtools.sort', $valorEm, 'a.valor', $direcao, $ordem); ?>
                            <?php echo Dica::html('COM_PROMETHEUS_CONFIGURACAO_COLUNA_VALOR_NA_BASE'); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_FONTE',
                                'a.fonte',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONFIGURACAO_COLUNA_REGISTRADA_POR',
                                'registrada_por',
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
                    $abre              = $this->podeEditar && $item->situacao === 'ativo' && !$bloqueadoPorOutro;
                    // A data da cotação é um dia, sem hora: não se converte de fuso.
                    $dia               = DataNaTela::paraTela((string) $item->data);
                    ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($item->moeda . ' ' . $dia); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->moeda); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'cotacoes.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($item->moeda); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($item->moeda); ?>
                            <?php endif; ?>
                            <span class="small text-muted">
                                <?php echo $this->escape((string) $item->nome_da_moeda); ?>
                            </span>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_DATA'); ?>
                            </span>
                            <?php echo $dia; ?>
                        </td>
                        <td class="d-block d-md-table-cell text-md-end">
                            <span class="d-md-none fw-bold"><?php echo $valorEm; ?></span>
                            <?php echo NumeroNoIdioma::paraTela((string) $item->valor, CotacaoModel::CASAS_NA_TELA); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_FONTE'); ?>
                            </span>
                            <?php echo $this->escape((string) $item->fonte); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_COLUNA_REGISTRADA_POR'); ?>
                            </span>
                            <?php echo $this->escape((string) $item->registrada_por); ?>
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
