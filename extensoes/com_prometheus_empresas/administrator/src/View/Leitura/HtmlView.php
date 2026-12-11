<?php

namespace Prometheus\Component\Empresas\Administrator\View\Leitura;

use Prometheus\Biblioteca\Joomla\Mvc\VisaoDeLeitura;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta só para leitura do registro, aberta pela referência de outra lista ou ficha (ADR 0018).
 */
class HtmlView extends VisaoDeLeitura
{
    protected const string OPCAO = EmpresasComponent::OPCAO;

    protected const array FICHAS = ['empresa'];

    protected const string CAMPO_DO_NOME = 'razao_social';
}
