<?php

namespace Prometheus\Component\Regras\Administrator\View\Parametros;

use Prometheus\Component\Regras\Administrator\View\ListaDasRegras;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos parâmetros (RF-ADM-002, RF-REG-001, RD-07). Sem Novo nem Inativar: o parâmetro existe porque o código o
 * lê (a semente de cada componente o cria); o que muda é a vigência, na ficha.
 */
class HtmlView extends ListaDasRegras
{
    protected const string TITULO = 'COM_PROMETHEUS_REGRAS_PARAMETROS_TITULO';
}
