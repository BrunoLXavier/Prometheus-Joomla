<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/** @var \Prometheus\Component\Regras\Administrator\View\Parametro\HtmlView $this */

// Nada se apaga: mudar é agendar vigência nova; a agendada se cancela antes de começar (RD-07).
$item    = $this->item;
$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_regras/layouts';
$acao    = Route::_('index.php?option=com_prometheus_regras&view=parametro&layout=edit&id=' . (int) $item->id);
$tipo    = ['tipo' => $item->tipo, 'moeda' => $item->moeda, 'unidade' => $item->unidade];
?>
<div class="main-card">
<?php
echo HTMLHelper::_('uitab.startTabSet', 'fichaAbas', ['active' => 'dados', 'recall' => true, 'breakpoint' => 768]);
?>
<?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', 'dados', Text::_('COM_PROMETHEUS_REGRAS_ABA_DADOS')); ?>
<form action="<?php echo $acao; ?>" method="post" name="adminForm" id="item-form" class="form-validate">
        <div class="row">
            <div class="col-12">
                <h2 class="h4"><?php echo Text::_('COM_PROMETHEUS_REGRAS_NOVA_VIGENCIA'); ?></h2>
                <?php echo $this->form->renderFieldset('vigencia'); ?>
            </div>
            <div class="col-12">
                <?php echo LayoutHelper::render('parametro', ['view' => $this], $layouts); ?>
            </div>
        </div>
    <?php echo $this->form->renderControlFields(); ?>
</form>

    <h2 class="h4 mt-3"><?php echo Text::_('COM_PROMETHEUS_REGRAS_VIGENCIAS'); ?></h2>
    <table class="table" id="vigenciaList">
        <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_REGRAS_VIGENCIAS'); ?></caption>
        <thead>
            <tr class="d-none d-md-table-row">
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_COLUNA_VALOR'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_COLUNA_DE'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_COLUNA_ATE'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_COLUNA_MOTIVO'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_REGRAS_COLUNA_POR'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->vigencias as $vigencia) :
            $cancelada = $vigencia->situacao !== 'ativo';
            $agendada  = !$cancelada && (string) $vigencia->inicio > $this->agora;
            ?>
            <tr class="d-block d-md-table-row">
                <th scope="row" class="d-block d-md-table-cell">
                    <?php echo LayoutHelper::render('valor', ['valor' => $vigencia->valor] + $tipo, $layouts); ?>
                    <?php if ($cancelada) : ?>
                        <span class="badge bg-secondary">
                            <?php echo Text::_('COM_PROMETHEUS_REGRAS_CANCELADA'); ?>
                        </span>
                    <?php elseif ($agendada) : ?>
                        <span class="badge bg-info"><?php echo Text::_('COM_PROMETHEUS_REGRAS_AGENDADA'); ?></span>
                    <?php endif; ?>
                </th>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold"><?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_DE'); ?></span>
                    <?php echo DataNaTela::diaDoInstante($vigencia->inicio); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold"><?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_ATE'); ?></span>
                    <?php // O fim gravado é o primeiro instante em que já não vale: o último dia é o do segundo antes.
                    $ate = $vigencia->fim ? (string) Factory::getDate($vigencia->fim)->modify('-1 second') : '';
                    echo $ate ? DataNaTela::diaDoInstante($ate) : Text::_('COM_PROMETHEUS_REGRAS_SEM_VALOR'); ?>
                </td>
                <td class="d-block d-md-table-cell text-break">
                    <span class="d-md-none fw-bold"><?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_MOTIVO'); ?></span>
                    <?php echo $this->escape($vigencia->motivo); ?>
                    <?php if ($cancelada) : ?>
                        <div class="small text-muted">
                            <?php echo Text::sprintf(
                                'COM_PROMETHEUS_REGRAS_MOTIVO_DO_CANCELAMENTO',
                                $this->escape((string) $vigencia->motivo_inativacao)
                            ); ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold"><?php echo Text::_('COM_PROMETHEUS_REGRAS_COLUNA_POR'); ?></span>
                    <?php echo $vigencia->autor === null
                        ? Text::_('COM_PROMETHEUS_REGRAS_SISTEMA')
                        : $this->escape($vigencia->autor); ?>,
                    <?php echo DataNaTela::comHora($vigencia->created); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($this->cancelamento !== null) : ?>
        <form action="<?php echo $acao; ?>" method="post" id="cancelamento-form" class="form-validate">
            <h3 class="h5"><?php echo Text::_('COM_PROMETHEUS_REGRAS_CANCELAR_VIGENCIA'); ?></h3>
            <p class="text-muted"><?php echo Text::_('COM_PROMETHEUS_REGRAS_CANCELAR_VIGENCIA_DESC'); ?></p>
            <?php echo $this->cancelamento->renderFieldset('cancelamento'); ?>
            <?php // Sem a validação do navegador: o campo vazio volta pelo servidor, com a mensagem e o "→ Ir". ?>
            <button type="submit" class="btn btn-danger" formnovalidate>
                <?php echo Text::_('COM_PROMETHEUS_REGRAS_CANCELAR_VIGENCIA'); ?>
            </button>
            <input type="hidden" name="task" value="parametro.cancelarVigencia">
            <input type="hidden" name="id" value="<?php echo (int) $item->id; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    <?php endif; ?>
<?php echo HTMLHelper::_('uitab.endTab'); ?>

<?php foreach ($this->abas as $aba) : ?>
    <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba->chave, Text::_($aba->titulo)); ?>
    <?php // O addTab escapa o título; a chave só aceita [a-z0-9_] e o HTML vem escapado pela extensão dona. ?>
    <?php echo $aba->html; ?>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>
<?php endforeach; ?>

<?php echo HTMLHelper::_('uitab.endTabSet'); ?>
</div>
