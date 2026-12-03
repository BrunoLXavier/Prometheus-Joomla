<?php

namespace Prometheus\Component\Regras\Administrator\View\Requisito;

use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Regras\Administrator\View\FichaDasRegras;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do requisito da transição (RF-REG-002, RN-71).
 */
class HtmlView extends FichaDasRegras
{
    protected const string FICHA         = 'requisito';
    protected const string CONTEXTO      = Contexto::REGRAS_REQUISITO;
    protected const string TITULO_NOVO   = 'COM_PROMETHEUS_REGRAS_REQUISITO_NOVO';
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_REGRAS_REQUISITO_EDITAR';
}
