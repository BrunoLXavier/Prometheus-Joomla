<?php

namespace Prometheus\Component\Configuracao\Administrator\Controller;

use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista (ver ListaDoCadastro).
 */
class DominiosController extends ListaDoCadastro
{
    protected const string LISTA = 'dominios';

    protected const string CONTEXTO = ConfiguracaoComponent::CONTEXTO_DOMINIO;

    protected const string FICHA = 'Dominio';
}
