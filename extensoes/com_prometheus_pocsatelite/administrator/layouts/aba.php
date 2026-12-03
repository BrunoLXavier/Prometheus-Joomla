<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * @var array{idDoRegistro: int, cumprido: bool, link: string} $displayData  O link fica vazio sem core.options.
 */

$cumprido = (bool) $displayData['cumprido'];
$classe   = $cumprido ? 'alert-success' : 'alert-warning';
$situacao = $cumprido ? 'COM_PROMETHEUS_POCSATELITE_ABA_CUMPRIDO' : 'COM_PROMETHEUS_POCSATELITE_ABA_PENDENTE';
?>
<div class="p-3">
    <p><?php echo Text::sprintf('COM_PROMETHEUS_POCSATELITE_ABA_REGISTRO', (int) $displayData['idDoRegistro']); ?></p>
    <div class="alert <?php echo $classe; ?>" role="status">
        <?php echo Text::_($situacao); ?>
    </div>
    <?php if ($displayData['link'] !== '') : ?>
        <a class="btn btn-secondary" href="<?php echo Route::_($displayData['link']); ?>">
            <?php echo Text::_('COM_PROMETHEUS_POCSATELITE_ABA_ABRIR_OPCOES'); ?>
        </a>
    <?php endif; ?>
</div>
