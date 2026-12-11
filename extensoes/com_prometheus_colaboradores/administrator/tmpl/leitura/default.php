<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Layout\LayoutHelper;

/**
 * Consulta só para leitura do registro, na janela (ADR 0018): o layout comum da biblioteca.
 *
 * @var \Prometheus\Biblioteca\Joomla\Mvc\VisaoDeLeitura $this
 */
echo LayoutHelper::render(
    'prometheus.registro.leitura',
    ['form' => $this->form],
    JPATH_LIBRARIES . '/prometheus/layouts'
);
