<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos requisitos das transições: desbloquear, inativar, reativar e excluir definitivamente (ver ListaDasRegras).
 */
class RequisitosController extends ListaDasRegras
{
    protected const string LISTA = 'requisitos';

    protected const string CONTEXTO = RegrasComponent::CONTEXTO_REQUISITO;

    protected const string FICHA = 'Requisito';

    protected const TAREFAS = ['checkin', 'inativar', 'reativar', 'excluirdefinitivamente'];
}
