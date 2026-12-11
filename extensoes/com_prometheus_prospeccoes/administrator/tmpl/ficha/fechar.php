<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * A página de "feito": o script avisa a ficha, que fecha a janela e se recarrega com as mensagens; aberta fora da
 * janela, o script segue o link para a ficha.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$ficha = 'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . $this->prospeccao['id'];
?>
<p class="p-3">
    <a href="<?php echo $this->escape(Route::_($ficha, false)); ?>" data-prometheus-voltar>
        <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VOLTAR_A_FICHA'); ?>
    </a>
</p>
