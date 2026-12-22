<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Extension\MinhasNaConsulta;

/**
 * Lista Prospecções (mockup "Lista de prospecções"): no celular cada linha vira um cartão, com o rótulo de cada
 * célula antes do valor. A identificação abre a ficha, que não bloqueia: o bloqueio vem só ao editar uma seção. O
 * cadeado diz quem edita; desbloquear é pelos Bloqueios ativos.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Prospeccoes\HtmlView $this
 */
$ordem    = $this->escape((string) $this->state->get('list.ordering'));
$direcao  = $this->escape((string) $this->state->get('list.direction'));
$ficha    = 'index.php?option=com_prometheus_prospeccoes&view=ficha&id=';
$semValor = Text::_('COM_PROMETHEUS_PROSPECCOES_SEM_VALOR');
// O Valor e a trilha simplificada se calculam na leitura (RN-76, RN-67).
$aCalcular    = Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_A_CALCULAR');
$simplificada = Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SIMPLIFICADA');
$completa     = Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_COMPLETA');
$finais   = ['aceita' => 'bg-success', 'recusada' => 'bg-secondary', 'desistencia' => 'bg-secondary',
    'nao_aderente' => 'bg-secondary'];
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_prospeccoes&view=prospeccoes'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_(
                    $this->state->get('filter.minhas') === MinhasNaConsulta::SO_AS_MINHAS
                        ? 'COM_PROMETHEUS_PROSPECCOES_SEM_MINHAS' : 'COM_PROMETHEUS_PROSPECCOES_SEM_ITENS'
                ); ?>
            </div>
        <?php else : ?>
            <table class="table" id="prospeccaoList">
                <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_TITULO'); ?></caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_PROSPECCAO',
                                'a.codigo',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_EMPRESA',
                                'a.empresa_id',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_STATUS',
                                's.ordering',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_LIDER',
                                'a.lider_id',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_AREA',
                                'a.area',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_TEMPERATURA',
                                'a.temperatura',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col" class="text-md-end">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_VALOR',
                                'valor_da_prospeccao',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_TRILHA',
                                'na_trilha',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_PROSPECCOES_COLUNA_ATUALIZADA',
                                'a.modified',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) : ?>
                    <tr class="d-block d-md-table-row">
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'prospeccoes.',
                                    false
                                ); ?>
                            <?php endif; ?>
                            <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                <?php echo $this->escape($item->identificacao); ?>
                            </a>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_EMPRESA'); ?>
                            </span>
                            <?php echo $this->escape($item->empresa ?: $semValor); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_STATUS'); ?>
                            </span>
                            <span class="badge <?php echo $finais[$item->status] ?? 'bg-info'; ?>">
                                <?php echo $this->escape($item->rotuloStatus ?: $semValor); ?>
                            </span>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_LIDER'); ?>
                            </span>
                            <?php echo $this->escape($item->lider ?: $semValor); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_AREA'); ?>
                            </span>
                            <?php echo $this->escape($item->rotuloArea ?: $semValor); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_TEMPERATURA'); ?>
                            </span>
                            <?php echo $this->escape($item->rotuloTemp ?: $semValor); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-md-end">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_VALOR'); ?>
                            </span>
                            <?php echo $this->escape($item->solucao['valor'] ?: $aCalcular); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_TRILHA'); ?>
                            </span>
                            <span class="badge <?php echo $item->solucao['trilha'] ? 'bg-success' : 'bg-secondary'; ?>">
                                <?php echo $item->solucao['trilha'] ? $simplificada : $completa; ?>
                            </span>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_COLUNA_ATUALIZADA'); ?>
                            </span>
                            <?php echo DataNaTela::diaDoInstante($item->modified); ?>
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
