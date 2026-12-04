<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * Pílula da situação nas listas e nas abas das Empresas.
 *
 * @var array{situacao: string} $displayData
 */
?>
<?php if ($displayData['situacao'] === 'ativo') : ?>
    <span class="badge bg-success"><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_SITUACAO_ATIVO'); ?></span>
<?php else : ?>
    <span class="badge bg-secondary"><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_SITUACAO_INATIVO'); ?></span>
<?php endif; ?>
