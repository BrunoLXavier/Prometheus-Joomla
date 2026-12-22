<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;

/** @var \Prometheus\Component\Demandas\Administrator\View\Versoes\HtmlView $this */

// No celular cada linha vira um cartão. O rascunho abre para edição (check-out); as outras, só para consulta.
$usuario = $this->getCurrentUser();
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
$opcao   = 'index.php?option=com_prometheus_demandas';
$selos   = ['rascunho' => 'bg-warning text-dark', 'publicada' => 'bg-success', 'arquivada' => 'bg-secondary'];
$nomes   = [
    'rascunho'  => 'COM_PROMETHEUS_DEMANDAS_SITUACAO_RASCUNHO',
    'publicada' => 'COM_PROMETHEUS_DEMANDAS_EM_USO',
    'arquivada' => 'COM_PROMETHEUS_DEMANDAS_SITUACAO_ARQUIVADA',
];
$colunas = [
    'a.numero'    => 'COM_PROMETHEUS_DEMANDAS_COLUNA_VERSAO',
    'perguntas'   => 'COM_PROMETHEUS_DEMANDAS_COLUNA_PERGUNTAS',
    'a.situacao'  => 'COM_PROMETHEUS_DEMANDAS_COLUNA_SITUACAO',
    'a.publicada' => 'COM_PROMETHEUS_DEMANDAS_COLUNA_PUBLICADA',
];
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_($opcao . '&view=versoes'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_SEM_VERSOES'); ?></div>
        <?php else : ?>
            <table class="table" id="versaoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_VERSOES_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <?php foreach ($colunas as $coluna => $rotulo) : ?>
                            <th scope="col">
                                <?php echo HTMLHelper::_('searchtools.sort', $rotulo, $coluna, $direcao, $ordem); ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $rascunho = $item->situacao === 'rascunho';
                    $outro    = $item->checked_out && (int) $item->checked_out !== (int) $usuario->id;
                    $link     = $rascunho
                        ? $opcao . '&task=versao.edit&id=' . (int) $item->id
                        : $opcao . '&view=versao&layout=leitura&id=' . (int) $item->id;
                    $nome     = Text::sprintf('COM_PROMETHEUS_DEMANDAS_VERSAO_N', (int) $item->numero);
                    ?>
                    <tr class="d-block d-md-table-row">
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'versoes.',
                                    false
                                ); ?>
                            <?php endif; ?>
                            <?php if ($outro) : ?>
                                <?php echo $nome; ?>
                            <?php else : ?>
                                <a href="<?php echo Route::_($link); ?>"><?php echo $nome; ?></a>
                            <?php endif; ?>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_COLUNA_PERGUNTAS'); ?>
                            </span>
                            <?php echo (int) $item->perguntas; ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_COLUNA_SITUACAO'); ?>
                            </span>
                            <span class="badge <?php echo $selos[$item->situacao] ?? 'bg-secondary'; ?>">
                                <?php echo Text::_($nomes[$item->situacao] ?? $item->situacao); ?>
                            </span>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_COLUNA_PUBLICADA'); ?>
                            </span>
                            <?php echo $item->publicada
                                ? DataNaTela::diaDoInstante($item->publicada)
                                : '—'; ?>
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
