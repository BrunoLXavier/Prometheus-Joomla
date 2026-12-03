<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeLista;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das listas das Regras: desbloquear e, onde a lista declara, inativar, reativar e excluir definitivamente (da
 * base da biblioteca, com o motivo e a permissão de cada uma). Toda outra tarefa herdada é recusada.
 */
abstract class ListaDasRegras extends ControladorDeLista
{
    protected const string OPCAO = RegrasComponent::OPCAO;

    /**
     * Modelo da ficha, que as tarefas usam para o check-out.
     */
    protected const string FICHA = '';

    /**
     * Tarefas que a lista aceita, em minúsculas (como o BaseController as registra).
     *
     * @var list<string>
     */
    protected const TAREFAS = ['checkin'];

    /**
     * @param   string  $task  Tarefa pedida.
     *
     * @return  mixed
     */
    public function execute($task)
    {
        if (!\in_array(strtolower((string) $task), static::TAREFAS, true)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return parent::execute($task);
    }

    /**
     * Desbloqueia os marcados; exige core.edit. Desbloquear o de outra pessoa exige ainda core.manage no com_checkin.
     *
     * @return  bool
     */
    public function checkin()
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.edit', $this->option)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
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
    public function getModel($name = '', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name ?: static::FICHA, $prefix, $config);
    }
}
