<?php

namespace Prometheus\Component\Poc\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista: só o desbloqueio. O AdminController confere o token; a permissão é conferida aqui.
 */
class ItensController extends AdminController
{
    /**
     * Ver PocComponent::OPCAO.
     *
     * @var string
     */
    protected $option = PocComponent::OPCAO;

    /**
     * O inflector do Joomla é inglês: o plural de "item" não sai "itens" sozinho.
     *
     * @var string
     */
    protected $view_list = 'itens';

    /**
     * Recusa as tarefas herdadas que não valem para o item (publicar, ordenar, excluir, lote, transição em lote).
     *
     * @param   string  $task  Tarefa pedida.
     *
     * @return  mixed
     */
    public function execute($task)
    {
        if (strtolower((string) $task) !== 'checkin') {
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
