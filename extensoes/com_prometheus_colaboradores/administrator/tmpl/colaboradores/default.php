<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\View\TextoDaCarga;

/** @var \Prometheus\Component\Colaboradores\Administrator\View\Colaboradores\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise('core.edit', ColaboradoresComponent::OPCAO);
$ficha      = 'index.php?option=com_prometheus_colaboradores&task=colaborador.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_colaboradores/layouts';
$semValor   = Text::_('COM_PROMETHEUS_COLABORADORES_SEM_VALOR');
// Rótulo => coluna por que a lista se ordena; a carga vem das outras extensões, por evento, e não se ordena no banco.
$colunas    = [
    'COM_PROMETHEUS_COLABORADORES_CAMPO_AREAS_LABEL'  => 'area_principal',
    'COM_PROMETHEUS_COLABORADORES_COLUNA_APTO'        => 'aptidao',
    'COM_PROMETHEUS_COLABORADORES_COLUNA_PROSPECCOES' => null,
    'COM_PROMETHEUS_COLABORADORES_COLUNA_PROJETOS'    => null,
    'COM_PROMETHEUS_COLABORADORES_COLUNA_SITUACAO'    => 'a.situacao',
];
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_colaboradores&view=colaboradores'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_SEM_ITENS'); ?></div>
        <?php else : ?>
            <table class="table" id="colaboradorList">
                <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_TITULO'); ?></caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_COLABORADORES_COLUNA_COLABORADOR',
                                'nome',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <?php foreach ($colunas as $coluna => $ordenacao) : ?>
                            <th scope="col">
                                <?php echo $ordenacao === null
                                    ? Dica::coluna($coluna)
                                    : HTMLHelper::_('searchtools.sort', $coluna, $ordenacao, $direcao, $ordem); ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $bloqueadoPorOutro = $item->checked_out && (int) $item->checked_out !== (int) $usuario->id;
                    $podeDesbloquear   = $usuario->authorise('core.manage', 'com_checkin') || !$bloqueadoPorOutro;
                    $abre              = $podeEditar && $item->situacao === 'ativo' && !$bloqueadoPorOutro;
                    $areas             = array_map(
                        fn (array $a) => $a['principal']
                            ? Text::sprintf('COM_PROMETHEUS_COLABORADORES_AREA_PRINCIPAL', $a['rotulo'])
                            : $a['rotulo'],
                        $item->areas
                    );
                    $aptidoes          = array_filter([
                        $item->apto_conduzir ? Text::_('COM_PROMETHEUS_COLABORADORES_APTO_CONDUZIR') : '',
                        $item->apto_executar ? Text::_('COM_PROMETHEUS_COLABORADORES_APTO_EXECUTAR') : '',
                    ]);
                    $conta             = $item->usuario
                        ? Text::sprintf('COM_PROMETHEUS_COLABORADORES_USUARIO', $item->usuario)
                        : Text::_('COM_PROMETHEUS_COLABORADORES_SEM_CONTA');
                    $valores           = [
                        $areas === [] ? $semValor : $this->escape(implode(', ', $areas)),
                        $aptidoes === [] ? $semValor : $this->escape(implode(', ', $aptidoes)),
                        $this->escape(
                            TextoDaCarga::de($item->carga['conducao'] ?? null, $this->limites['conducao'] ?? null)
                        ),
                        $this->escape(
                            TextoDaCarga::de($item->carga['execucao'] ?? null, $this->limites['execucao'] ?? null)
                        ),
                        LayoutHelper::render('situacao', ['situacao' => $item->situacao], $layouts),
                    ];
                    ?>
                    <tr class="d-block d-md-table-row" data-prometheus-nome="<?php echo $this->escape($item->nome); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->nome); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'colaboradores.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($item->nome); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($item->nome); ?>
                            <?php endif; ?>
                            <div class="small text-body-secondary fw-normal">
                                <?php echo $this->escape(implode(' · ', array_filter([$item->cargo, $conta]))); ?>
                            </div>
                        </th>
                        <?php foreach ($valores as $c => $valor) : ?>
                            <td class="d-block d-md-table-cell">
                                <span class="d-md-none fw-bold"><?php echo Text::_(array_keys($colunas)[$c]); ?></span>
                                <?php echo $valor; ?>
                            </td>
                        <?php endforeach; ?>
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
