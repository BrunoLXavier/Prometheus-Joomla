<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Colaboradores\Administrator\View\TextoDaCarga;

/**
 * Uma fila na tela "Filas por área", só leitura: posição, colaborador (o nome abre a ficha na aba Carga e filas),
 * última designação ("nunca" sem nenhuma), carga contra o limite (prospecções conduzidas a partir da Apresentação e
 * delegações pendentes) e "Carga cheia", "Ajuste manual" ou "Disponível"; "Reordenar" para quem pode, ou quem a
 * reordena agora.
 *
 * @var array{fila: ?\stdClass, usuario: int, podeEditar: bool, podeReordenar: bool} $displayData
 * @var \Joomla\CMS\Layout\FileLayout $this
 */
$fila      = $displayData['fila'];
$ficha     = 'index.php?option=com_prometheus_colaboradores&task=colaborador.edit&id=';
$reordenar = 'index.php?option=com_prometheus_colaboradores&task=fila.edit&id=';
$usuario   = $displayData['usuario'];
$outro     = $fila !== null && (int) $fila->checked_out > 0 && (int) $fila->checked_out !== $usuario;
$colunas   = [
    'COM_PROMETHEUS_COLABORADORES_COLUNA_ULTIMA_DESIGNACAO',
    'COM_PROMETHEUS_COLABORADORES_COLUNA_CARGA',
    'COM_PROMETHEUS_COLABORADORES_COLUNA_SITUACAO',
];
?>
<?php if ($fila === null || $fila->membros === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_FILA_VAZIA'); ?></div>
<?php else : ?>
    <?php if ($outro) : ?>
        <div class="alert alert-warning" role="status">
            <?php echo Text::sprintf(
                'COM_PROMETHEUS_COLABORADORES_FILA_EM_REORDENACAO',
                $this->escape((string) Factory::getContainer()->get(UserFactoryInterface::class)
                    ->loadUserById((int) $fila->checked_out)->name),
                DataNaTela::comHora(new \DateTimeImmutable((string) $fila->checked_out_time, new \DateTimeZone('UTC')))
            ); ?>
        </div>
    <?php endif; ?>
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_FILAS_TITULO'); ?></caption>
        <thead>
            <tr class="d-none d-md-table-row">
                <th scope="col" class="w-1"><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_POS'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_COLABORADOR'); ?></th>
                <?php foreach ($colunas as $coluna) : ?>
                    <th scope="col"><?php echo Text::_($coluna); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($fila->membros as $membro) :
                $valores = [
                    $membro->ultima_designacao === null
                        ? Text::_('COM_PROMETHEUS_COLABORADORES_NUNCA')
                        : HTMLHelper::_('date', $membro->ultima_designacao, Text::_('DATE_FORMAT_LC4')),
                    $this->escape(TextoDaCarga::de($membro->carga, $fila->limite)),
                    $membro->carga !== null && $fila->limite !== null && $membro->carga >= (int) $fila->limite
                        ? '<span class="badge bg-danger">'
                            . Text::_('COM_PROMETHEUS_COLABORADORES_CARGA_CHEIA') . '</span>'
                        : ((int) $membro->ajuste_manual === 1
                        ? '<span class="badge bg-warning text-dark">'
                            . Text::_('COM_PROMETHEUS_COLABORADORES_AJUSTE_MANUAL') . '</span>'
                        : '<span class="badge bg-success">'
                            . Text::_('COM_PROMETHEUS_COLABORADORES_DISPONIVEL') . '</span>'),
                ];
                ?>
                <tr class="d-block d-md-table-row">
                    <td class="d-inline-block d-md-table-cell fw-bold"><?php echo (int) $membro->posicao; ?></td>
                    <th scope="row" class="d-inline-block d-md-table-cell">
                        <?php if ($displayData['podeEditar']) : ?>
                            <a href="<?php echo Route::_($ficha . (int) $membro->colaborador_id) . '#carga'; ?>">
                                <?php echo $this->escape($membro->nome); ?>
                            </a>
                        <?php else : ?>
                            <?php echo $this->escape($membro->nome); ?>
                        <?php endif; ?>
                    </th>
                    <?php foreach ($valores as $c => $valor) : ?>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold"><?php echo Text::_($colunas[$c]); ?></span>
                            <?php echo $valor; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php if ($fila !== null && $displayData['podeReordenar'] && count($fila->membros) > 1) : ?>
    <a class="btn btn-primary mb-3" href="<?php echo Route::_($reordenar . (int) $fila->id); ?>">
        <span class="icon-sort" aria-hidden="true"></span>
        <?php echo Text::_('COM_PROMETHEUS_COLABORADORES_REORDENAR'); ?>
    </a>
<?php endif; ?>
