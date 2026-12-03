<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Abas Moedas e Cotações da tela "Moedas e cotações"; cada aba é uma lista própria. A aba Moedas só aparece para quem
 * mantém o cadastro (core.create): quem só registra cotação vê a lista das cotações sem abas.
 *
 * @var array{ativa: string} $displayData
 */
$abas = [
    'cotacoes' => Text::_('COM_PROMETHEUS_CONFIGURACAO_ABA_COTACOES'),
    'moedas'   => Text::_('COM_PROMETHEUS_CONFIGURACAO_ABA_MOEDAS'),
];
?>
<ul class="nav nav-tabs mb-3">
    <?php foreach ($abas as $visao => $titulo) : ?>
        <li class="nav-item">
            <?php if ($visao === $displayData['ativa']) : ?>
                <a class="nav-link active" aria-current="page" href="#"><?php echo $titulo; ?></a>
            <?php else : ?>
                <a class="nav-link"
                    href="<?php echo Route::_('index.php?option=com_prometheus_configuracao&view=' . $visao); ?>">
                    <?php echo $titulo; ?>
                </a>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
