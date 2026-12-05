<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * Pílula da situação do colaborador na lista e no quadro "Registro".
 *
 * @var array{situacao: string} $displayData
 */
$ativo = $displayData['situacao'] === 'ativo';
?>
<span class="badge <?php echo $ativo ? 'bg-success' : 'bg-secondary'; ?>">
    <?php echo Text::_($ativo
        ? 'COM_PROMETHEUS_COLABORADORES_SITUACAO_ATIVO'
        : 'COM_PROMETHEUS_COLABORADORES_SITUACAO_INATIVO'); ?>
</span>
