<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Layout\LayoutHelper;

/** @var \Prometheus\Component\Empresas\Administrator\View\Contrato\HtmlView $this */

echo LayoutHelper::render(
    'ficha',
    [
        'view'   => $this,
        'ficha'  => 'contrato',
        'linhas' => [['empresa_id'], ['numero', 'data', 'origem'], ['natureza'], ['observacoes']],
    ],
    JPATH_ADMINISTRATOR . '/components/com_prometheus_empresas/layouts'
);
