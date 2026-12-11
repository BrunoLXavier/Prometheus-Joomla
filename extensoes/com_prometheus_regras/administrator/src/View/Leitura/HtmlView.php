<?php

namespace Prometheus\Component\Regras\Administrator\View\Leitura;

use Prometheus\Biblioteca\Joomla\Mvc\VisaoDeLeitura;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta só para leitura do registro, aberta pela referência de outra lista ou ficha (ADR 0018).
 */
class HtmlView extends VisaoDeLeitura
{
    protected const string OPCAO = RegrasComponent::OPCAO;

    protected const array FICHAS = ['requisito'];

    protected const string CAMPO_DO_NOME = 'codigo';
}
