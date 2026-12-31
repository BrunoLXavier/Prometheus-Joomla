<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * A mensagem de travamento da Aceita (RN-72), com o cadeado: a mesma no alto da ficha e da janela "Dados da
 * prospecção".
 */
?>
<div class="alert alert-info d-flex gap-2" role="status">
    <span class="icon-lock mt-1" aria-hidden="true"></span>
    <span><?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_ACEITA_TRAVADA'); ?></span>
</div>
