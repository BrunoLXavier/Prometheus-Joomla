<?php

namespace Prometheus\Component\Termos\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeLista;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista do dicionário: desbloquear, inativar, reativar e excluir definitivamente (as três últimas da base da
 * biblioteca, com o motivo e a permissão de cada uma). Reativar avisa os outros termos que usam os sinônimos do
 * reativado (PEN-189). Toda outra tarefa herdada é recusada.
 */
class TermosController extends ControladorDeLista
{
    protected const string OPCAO = TermosComponent::OPCAO;

    protected const string LISTA = 'termos';

    protected const string CONTEXTO = TermosComponent::CONTEXTO_TERMO;

    private const TAREFAS = ['checkin', 'inativar', 'reativar', 'excluirdefinitivamente'];

    /**
     * @param   string  $task  Tarefa pedida.
     *
     * @return  mixed
     */
    public function execute($task)
    {
        if (!\in_array(strtolower((string) $task), self::TAREFAS, true)) {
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

    public function reativar(): void
    {
        parent::reativar();

        /** @var TermosComponent $componente */
        $componente = $this->app->bootComponent($this->option);
        $tabela     = $this->getModel()->getTable();

        foreach ((array) $this->input->get('cid', [], 'int') as $id) {
            if ($tabela->load((int) $id) && $tabela->situacao === 'ativo') {
                AvisoDosAfetados::enfileirar($this->app, $componente->termosAfetados()->doReativado((int) $id));
            }
        }
    }

    /**
     * @param   string                $name    Modelo.
     * @param   string                $prefix  Prefixo.
     * @param   array<string, mixed>  $config  Configuração.
     *
     * @return  BaseDatabaseModel
     */
    public function getModel($name = 'Termo', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
