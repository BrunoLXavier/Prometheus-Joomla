<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista das empresas (ver ListaDoCadastro).
 */
class EmpresasController extends ListaDoCadastro
{
    protected const string LISTA = 'empresas';

    protected const string CONTEXTO = EmpresasComponent::CONTEXTO_EMPRESA;

    protected const string FICHA = 'Empresa';
}
