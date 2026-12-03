<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Dominio;

use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Configuracao\Administrator\View\FichaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do domínio.
 */
class HtmlView extends FichaDoCadastro
{
    protected const string FICHA         = 'dominio';
    protected const string CONTEXTO      = Contexto::CONFIGURACAO_DOMINIO;
    protected const string TITULO_NOVO   = 'COM_PROMETHEUS_CONFIGURACAO_DOMINIO_NOVO';
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_CONFIGURACAO_DOMINIO_EDITAR';
}
