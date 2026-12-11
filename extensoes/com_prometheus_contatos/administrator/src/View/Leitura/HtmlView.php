<?php

namespace Prometheus\Component\Contatos\Administrator\View\Leitura;

use Prometheus\Biblioteca\Joomla\Mvc\VisaoDeLeitura;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta só para leitura do registro, aberta pela referência de outra lista ou ficha (ADR 0018).
 */
class HtmlView extends VisaoDeLeitura
{
    protected const string OPCAO = ContatosComponent::OPCAO;

    protected const array FICHAS = ['contato'];
}
