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

/**
 * Minhas delegações (mockup "Minhas delegações"): uma aba por situação, a busca, e a lista que vira cartão no celular.
 * "Responder" abre a resposta; na aba das pendentes, a linha marcada se cancela pelo diálogo do motivo.
 *
 * @var \Prometheus\Component\Delegacao\Administrator\View\Minhas\HtmlView $this
 */
$opcao   = 'index.php?option=com_prometheus_delegacao&view=minhas';
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
$abas    = [
    'aguardando'  => 'COM_PROMETHEUS_DELEGACAO_ABA_AGUARDANDO',
    'respondidas' => 'COM_PROMETHEUS_DELEGACAO_ABA_RESPONDIDAS',
] + ($this->delega ? ['delegadas' => 'COM_PROMETHEUS_DELEGACAO_ABA_DELEGADAS'] : []);
$marca     = $this->aba === 'delegadas';
$responder = 'index.php?option=com_prometheus_delegacao&view=responder&id=';
$colunas = [
    'prospeccao' => 'COM_PROMETHEUS_DELEGACAO_COLUNA_PROSPECCAO',
    'tipo'       => 'COM_PROMETHEUS_DELEGACAO_COLUNA_TIPO',
    'pessoa'     => $marca
        ? 'COM_PROMETHEUS_DELEGACAO_COLUNA_DESIGNADO' : 'COM_PROMETHEUS_DELEGACAO_COLUNA_DELEGADA_POR',
    'desde'      => 'COM_PROMETHEUS_DELEGACAO_COLUNA_DESDE',
    'situacao'   => 'COM_PROMETHEUS_DELEGACAO_COLUNA_SITUACAO',
];
$tipos   = [
    'conducao' => 'COM_PROMETHEUS_DELEGACAO_TIPO_CONDUCAO',
    'execucao' => 'COM_PROMETHEUS_DELEGACAO_TIPO_EXECUCAO',
];
$selos   = ['pendente' => 'bg-warning text-dark', 'aceita' => 'bg-success', 'recusada' => 'bg-danger'];
$nomes   = [
    'pendente'  => 'COM_PROMETHEUS_DELEGACAO_SITUACAO_PENDENTE',
    'aceita'    => 'COM_PROMETHEUS_DELEGACAO_SITUACAO_ACEITA',
    'recusada'  => 'COM_PROMETHEUS_DELEGACAO_SITUACAO_RECUSADA',
    'cancelada' => 'COM_PROMETHEUS_DELEGACAO_SITUACAO_CANCELADA',
];
$vazias  = [
    'aguardando'  => 'COM_PROMETHEUS_DELEGACAO_VAZIA_AGUARDANDO',
    'respondidas' => 'COM_PROMETHEUS_DELEGACAO_VAZIA_RESPONDIDAS',
    'delegadas'   => 'COM_PROMETHEUS_DELEGACAO_VAZIA_DELEGADAS',
];
$this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');
?>
<form action="<?php echo Route::_($opcao . '&aba=' . $this->aba); ?>" method="post" name="adminForm" id="adminForm">
    <div class="main-card p-3">
        <ul class="nav nav-tabs mb-3">
            <?php foreach ($abas as $aba => $rotulo) : ?>
                <li class="nav-item">
                    <a class="nav-link<?php echo $aba === $this->aba ? ' active' : ''; ?>"
                        <?php echo $aba === $this->aba ? 'aria-current="page"' : ''; ?>
                        href="<?php echo Route::_($opcao . '&aba=' . $aba); ?>">
                        <?php echo Text::sprintf($rotulo, (int) ($this->contagens[$aba] ?? 0)); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if ($this->items === []) : ?>
            <div class="alert alert-info"><?php echo Text::_($vazias[$this->aba]); ?></div>
        <?php else : ?>
            <table class="table" id="delegacaoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_MINHAS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <?php if ($marca) : ?>
                            <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <?php endif; ?>
                        <?php foreach ($colunas as $coluna => $rotulo) : ?>
                            <th scope="col">
                                <?php echo HTMLHelper::_('searchtools.sort', $rotulo, $coluna, $direcao, $ordem); ?>
                            </th>
                        <?php endforeach; ?>
                        <td></td>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $ficha = 'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . (int) $item->prospeccao_id;
                    ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($item->prospeccao); ?>">
                        <?php if ($marca) : ?>
                            <td class="d-inline-block d-md-table-cell text-center">
                                <?php echo HTMLHelper::_(
                                    'grid.id',
                                    $i,
                                    (int) $item->id,
                                    false,
                                    'cid',
                                    'cb',
                                    $item->prospeccao
                                ); ?>
                            </td>
                        <?php endif; ?>
                        <th scope="row" class="d-inline-block d-md-table-cell">
                            <a href="<?php echo Route::_($ficha); ?>">
                                <?php echo $this->escape($item->prospeccao); ?>
                            </a>
                            <div class="small text-body-secondary">
                                <?php echo $this->escape($item->empresa); ?>
                            </div>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold"><?php echo Text::_($colunas['tipo']); ?></span>
                            <?php echo Text::_($tipos[$item->tipo] ?? $tipos['conducao']); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold"><?php echo Text::_($colunas['pessoa']); ?></span>
                            <?php echo $this->escape($item->pessoa); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold"><?php echo Text::_($colunas['desde']); ?></span>
                            <?php echo DataNaTela::comHora($item->desde); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold"><?php echo Text::_($colunas['situacao']); ?></span>
                            <span class="badge <?php echo $selos[$item->situacao] ?? 'bg-secondary'; ?>">
                                <?php echo Text::_($nomes[$item->situacao] ?? $item->situacao); ?>
                            </span>
                            <?php if ($item->motivo) : ?>
                                <div class="small text-body-secondary">
                                    <?php echo $this->escape($item->motivo); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <?php if ($this->aba === 'aguardando') : ?>
                                <a class="btn btn-primary btn-sm"
                                    href="<?php echo Route::_($responder . (int) $item->id); ?>">
                                    <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_RESPONDER'); ?>
                                </a>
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
    <?php echo $marca ? DialogoDeMotivo::html(['cancelar' => 'COM_PROMETHEUS_DELEGACAO_CANCELAR']) : ''; ?>
</form>
