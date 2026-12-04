<?php

namespace Prometheus\Component\Empresas\Administrator\View\Empresas;

use Prometheus\Component\Empresas\Administrator\View\ListaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista das empresas (RF-ORG-002, 005, 007).
 */
class HtmlView extends ListaDoCadastro
{
    protected const string TITULO = 'COM_PROMETHEUS_EMPRESAS_EMPRESAS_TITULO';
    protected const string LISTA  = 'empresas';
    protected const string FICHA  = 'empresa';
}
