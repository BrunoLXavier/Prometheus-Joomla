<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\NomeDoComponente;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Regras\Administrator\Model\DispensasModel;
use Prometheus\Component\Regras\Administrator\Model\RotuloDoRequisito;

/** @var \Prometheus\Component\Regras\Administrator\View\Dispensas\HtmlView $this */

// No celular cada linha vira um cartão. Só a dispensa ativa se marca para encerrar, e só por quem a concedeu ou pelo
// Administrador.
$usuario = $this->getCurrentUser();
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_regras/layouts';
$colunas = [
    ['COM_PROMETHEUS_REGRAS_COLUNA_REGISTRO', 'a.contexto'],
    ['COM_PROMETHEUS_REGRAS_COLUNA_REQUISITO', 'r.codigo'],
    ['COM_PROMETHEUS_REGRAS_COLUNA_CONCEDIDA_POR', 'quem'],
    ['COM_PROMETHEUS_REGRAS_COLUNA_MOTIVO', 'a.motivo'],
    ['COM_PROMETHEUS_REGRAS_COLUNA_SITUACAO_DA_DISPENSA', 'a.situacao'],
];
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_regras&view=dispensas'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_REGRAS_SEM_DISPENSAS'); ?></div>
        <?php else : ?>
            <table class="table" id="dispensaList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_REGRAS_DISPENSAS_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <?php foreach ($colunas as [$rotulo, $coluna]) : ?>
                            <th scope="col">
                                <?php echo HTMLHelper::_('searchtools.sort', $rotulo, $coluna, $direcao, $ordem); ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $encerravel = $item->situacao === DispensasModel::ATIVA
                        && ($this->encerraQualquer || (int) $item->concedida_por === (int) $usuario->id);
                    $requisito  = RotuloDoRequisito::de($item, $this->transicoes);
                    $nomeDaLinha = RotuloDoRequisito::nome($item);
                    [$opcao, $entidade] = explode('.', (string) $item->contexto, 2) + ['', ''];
                    // O rótulo do registro vem de quem o guarda (a prospecção mostra a identificação).
                    $registro   = (ComponentHelper::isEnabled($opcao)
                        ? Fontes::daRelacao($opcao)?->rotulo($entidade, (int) $item->registro_id) : null)
                        ?? Text::sprintf(
                            'COM_PROMETHEUS_REGRAS_REGISTRO_DISPENSADO',
                            NomeDoComponente::de($opcao),
                            (int) $item->registro_id
                        );
                    ?>
                    <tr class="d-block d-md-table-row"
                        data-prometheus-nome="<?php echo $this->escape($nomeDaLinha . ' · ' . $registro); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php if ($encerravel) : ?>
                                <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $requisito); ?>
                            <?php endif; ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell text-break">
                            <?php echo $this->escape($registro); ?>
                        </th>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_REQUISITO'); ?>
                            </span>
                            <?php echo $this->consultaRequisito ? Referencia::link([
                                'nome'  => $requisito,
                                'opcao' => 'com_prometheus_regras',
                                'ficha' => 'requisito',
                                'id'    => (int) $item->requisito_id,
                            ]) : $this->escape($requisito); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_CONCEDIDA_POR'); ?>
                            </span>
                            <?php echo Text::sprintf(
                                'COM_PROMETHEUS_REGRAS_CONCEDIDA_POR_EM',
                                $this->escape((string) $item->quem),
                                DataNaTela::comHora($item->concedida_em)
                            ); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_MOTIVO'); ?>
                            </span>
                            <?php echo $this->escape($item->motivo); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_SITUACAO_DA_DISPENSA'); ?>
                            </span>
                            <?php echo LayoutHelper::render('dispensa', ['item' => $item], $layouts); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
    </div>
    <?php echo DialogoDeMotivo::html(['encerrarDispensa' => 'COM_PROMETHEUS_REGRAS_ENCERRAR_DISPENSA']); ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
