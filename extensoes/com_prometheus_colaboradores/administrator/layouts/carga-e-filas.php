<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Aba "Carga e filas" da ficha do colaborador (RN-34, RN-35, RN-37), só leitura: a carga contra os limites (— até a
 * entrega 3) e a posição em cada fila, com a última designação.
 *
 * @var array{view: \Prometheus\Component\Colaboradores\Administrator\View\Colaborador\HtmlView} $displayData
 */
$visao    = $displayData['view'];
$quadros  = [
    'COM_PROMETHEUS_COLABORADORES_PROSPECCOES_CONDUZIDAS' => $visao->carga['conducao'],
    'COM_PROMETHEUS_COLABORADORES_PROJETOS_EM_EXECUCAO'   => $visao->carga['execucao'],
];
?>
<div class="row">
    <?php foreach ($quadros as $titulo => $valor) : ?>
        <div class="col-12 col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="card-title h6"><?php echo Text::_($titulo); ?></h2>
                    <p class="fs-3 fw-bold mb-0"><?php echo $visao->escape($valor); ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<p class="small text-body-secondary"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_CARGA_AJUDA'); ?></p>
<?php if ($visao->filas === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_EM_NENHUMA_FILA'); ?></div>
<?php else : ?>
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_ABA_CARGA'); ?></caption>
        <thead>
            <tr class="d-none d-md-table-row">
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_FILA'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_POSICAO'); ?></th>
                <th scope="col">
                    <?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_ULTIMA_DESIGNACAO'); ?>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($visao->filas as $fila) : ?>
                <tr class="d-block d-md-table-row">
                    <th scope="row" class="d-block d-md-table-cell"><?php echo $visao->escape($fila['fila']); ?></th>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold">
                            <?php echo Text::_('COM_PROMETHEUS_COLABORADORES_COLUNA_POSICAO'); ?>
                        </span>
                        <?php echo Text::sprintf(
                            'COM_PROMETHEUS_COLABORADORES_CARGA_DE',
                            $fila['posicao'],
                            $fila['total']
                        ); ?>
                    </td>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold">
                            <?php echo Text::_('COM_PROMETHEUS_COLABORADORES_COLUNA_ULTIMA_DESIGNACAO'); ?>
                        </span>
                        <?php echo $fila['ultimaDesignacao'] === null
                            ? Text::_('COM_PROMETHEUS_COLABORADORES_NUNCA')
                            : HTMLHelper::_('date', $fila['ultimaDesignacao'], Text::_('DATE_FORMAT_LC4')); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
