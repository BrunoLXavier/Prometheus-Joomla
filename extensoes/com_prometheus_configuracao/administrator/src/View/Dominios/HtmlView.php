<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Dominios;

use Prometheus\Component\Configuracao\Administrator\View\ListaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos domínios (RF-ADM-003).
 */
class HtmlView extends ListaDoCadastro
{
    protected const string TITULO = 'COM_PROMETHEUS_CONFIGURACAO_DOMINIOS_TITULO';
    protected const string LISTA  = 'dominios';
    protected const string FICHA  = 'dominio';
}
