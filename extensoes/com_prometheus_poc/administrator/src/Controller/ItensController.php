<?php

namespace Prometheus\Component\Poc\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeLista;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista: desbloquear, inativar, reativar e excluir definitivamente (as três últimas vêm da base, com o
 * motivo). O AdminController confere o token; a permissão é conferida aqui e na base.
 */
class ItensController extends ControladorDeLista
{
    protected const string OPCAO = PocComponent::OPCAO;

    protected const string LISTA = 'itens';

    protected const string CONTEXTO = PocComponent::CONTEXTO_ITEM;

    /**
     * Tarefas que a lista aceita, em minúsculas (como o BaseController as registra).
     */
    private const TAREFAS = ['checkin', 'inativar', 'reativar', 'excluirdefinitivamente'];

    /**
     * Recusa as tarefas herdadas que não valem para o item (publicar, ordenar, excluir, lote, transição em lote).
     *
     * @param   string  $task  Tarefa pedida.
     *
     * @return  mixed
     */
    public function execute($task)
    {
        if (!\in_array(strtolower((string) $task), self::TAREFAS, true)) {
            $this->negar();
        }

        return parent::execute($task);
    }

    /**
     * Desbloqueia os itens marcados. Desbloquear o de outra pessoa exige ainda core.manage no com_checkin (FormModel).
     *
     * @return  bool
     */
    public function checkin()
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.edit', $this->option)) {
            $this->negar();
        }

        return parent::checkin();
    }

    /**
     * @param   string                $name    Modelo.
     * @param   string                $prefix  Prefixo.
     * @param   array<string, mixed>  $config  Configuração.
     *
     * @return  BaseDatabaseModel
     */
    public function getModel($name = 'Item', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    /**
     * @return  never
     *
     * @throws  NotAllowed
     */
    private function negar(): never
    {
        throw new NotAllowed($this->app->getLanguage()->_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
