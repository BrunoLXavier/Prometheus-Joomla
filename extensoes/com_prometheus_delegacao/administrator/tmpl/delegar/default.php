<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Delegar a condução (mockup "Delegar a condução"): a área (trocá-la recarrega a fila), a fila com posição, carga
 * contra o limite e alinhamento ao tema, com o rádio da escolha em cada linha (o sugerido já vem marcado), e a
 * justificativa.
 *
 * @var \Prometheus\Component\Delegacao\Administrator\View\Delegar\HtmlView $this
 */
$fila    = $this->fila;
$colunas = [
    'COM_PROMETHEUS_DELEGACAO_COLUNA_POS',
    'COM_PROMETHEUS_DELEGACAO_COLUNA_COLABORADOR',
    'COM_PROMETHEUS_DELEGACAO_COLUNA_CARGA',
    'COM_PROMETHEUS_DELEGACAO_COLUNA_ALINHAMENTO',
];
?>
<div class="main-card p-3">
    <form action="<?php echo Route::_('index.php'); ?>" method="get" class="mb-3">
        <input type="hidden" name="option" value="com_prometheus_delegacao">
        <input type="hidden" name="view" value="delegar">
        <input type="hidden" name="prospeccao" value="<?php echo (int) $this->prospeccao['id']; ?>">
        <?php echo $this->form->renderField('area'); ?>
    </form>
    <form action="<?php echo Route::_('index.php?option=com_prometheus_delegacao'); ?>" method="post"
        name="adminForm" id="adminForm" class="form-validate">
        <?php if ($fila['linhas'] === []) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_DELEGACAO_FILA_VAZIA'); ?></div>
        <?php else : ?>
            <table class="table">
                <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_DELEGACAO_FILA'); ?></caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <?php foreach ($colunas as $coluna) : ?>
                            <th scope="col"><?php echo Dica::coluna($coluna); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fila['linhas'] as $linha) : ?>
                        <tr class="d-block d-md-table-row">
                            <td class="d-inline-block d-md-table-cell fw-bold">
                                <?php echo (int) $linha['posicao']; ?>
                            </td>
                            <th scope="row" class="d-inline-block d-md-table-cell">
                                <?php echo $this->escolha($linha); ?>
                                <?php if ($linha['id'] === $fila['sugerido']) : ?>
                                    <span class="badge bg-primary">
                                        <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_SUGERIDO'); ?>
                                    </span>
                                <?php endif; ?>
                            </th>
                            <td class="d-block d-md-table-cell">
                                <span class="d-md-none fw-bold"><?php echo Text::_($colunas[2]); ?></span>
                                <?php echo Text::sprintf(
                                    'COM_PROMETHEUS_DELEGACAO_CARGA_DE',
                                    $linha['carga'],
                                    $fila['limite']
                                ); ?>
                                <?php if ($linha['cheio']) : ?>
                                    <span class="badge bg-danger">
                                        <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_CHEIA'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="d-block d-md-table-cell">
                                <span class="d-md-none fw-bold"><?php echo Text::_($colunas[3]); ?></span>
                                <?php echo Text::_($linha['principal'] ? 'COM_PROMETHEUS_DELEGACAO_AREA_PRINCIPAL'
                                    : 'COM_PROMETHEUS_DELEGACAO_AREA_APOIO'); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->form->renderField('justificativa'); ?>
        <?php endif; ?>
        <input type="hidden" name="prospeccao" value="<?php echo (int) $this->prospeccao['id']; ?>">
        <input type="hidden" name="area" value="<?php echo $this->escape($this->area); ?>">
        <input type="hidden" name="task" value="">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <p class="small text-body-secondary mb-0">
        <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_NINGUEM_DISPONIVEL'); ?>
        <button type="button" class="btn btn-link p-0 align-baseline"
            data-joomla-dialog="<?php echo $this->escape($this->janelaDaFilaEsgotada()); ?>"
            data-close-on-message data-reload-on-close>
            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_REGISTRAR_ESGOTADA'); ?>
        </button>
    </p>
</div>
