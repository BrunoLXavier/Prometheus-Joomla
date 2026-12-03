<?php

namespace Prometheus\Component\Regras\Administrator\View\Dispensas;

use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\View\ListaDasRegras;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispensas concedidas (RF-REG-002, RN-71): só leitura, com a volta aos requisitos.
 */
class HtmlView extends ListaDasRegras
{
    protected const string TITULO = 'COM_PROMETHEUS_REGRAS_DISPENSAS_TITULO';

    protected function botoesProprios(Toolbar $toolbar): void
    {
        $toolbar->linkButton('requisitos', 'COM_PROMETHEUS_REGRAS_VOLTAR_AOS_REQUISITOS')
            ->url(Route::_('index.php?option=' . RegrasComponent::OPCAO . '&view=requisitos', false))
            ->icon('icon-arrow-left');
    }
}
