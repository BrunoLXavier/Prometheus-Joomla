<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Auditoria\Administrator\Model\Rotulos;

/**
 * Aba Histórico da ficha de um registro (RD-12): os eventos da trilha dele, cada um com o link do detalhe. A ficha de
 * outro componente imprime este HTML como está, então tudo sai escapado aqui.
 *
 * @var array{itens: list<\stdClass>, total: int} $displayData
 */
$formato = Text::_('DATE_FORMAT_LC5');
?>
<?php if ($displayData['itens'] === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_AUDITORIA_SEM_EVENTOS'); ?></div>
<?php else : ?>
    <table class="table" id="historicoList">
        <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_AUDITORIA_ABA_HISTORICO'); ?></caption>
        <thead>
            <tr class="d-none d-md-table-row">
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_QUANDO'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_QUEM'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_ACAO'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_MOTIVO'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($displayData['itens'] as $item) : ?>
            <?php $detalhe = 'index.php?option=com_prometheus_auditoria&view=evento&id=' . (int) $item->id; ?>
            <tr class="d-block d-md-table-row">
                <th scope="row" class="d-block d-md-table-cell">
                    <a href="<?php echo Route::_($detalhe); ?>">
                        <?php echo HTMLHelper::_('date', $item->criado, $formato); ?>
                    </a>
                </th>
                <td class="d-block d-md-table-cell text-break">
                    <?php echo htmlspecialchars(
                        Rotulos::quem($item->quem, (int) $item->usuario_id),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <?php echo htmlspecialchars(Rotulos::acao($item->acao), ENT_QUOTES, 'UTF-8'); ?>
                </td>
                <td class="d-block d-md-table-cell text-break">
                    <?php echo htmlspecialchars((string) $item->motivo, ENT_QUOTES, 'UTF-8'); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($displayData['total'] > count($displayData['itens'])) : ?>
        <p class="small text-muted">
            <?php echo Text::sprintf('COM_PROMETHEUS_AUDITORIA_MAIS_NA_TRILHA', (int) $displayData['total']); ?>
        </p>
    <?php endif; ?>
<?php endif; ?>
