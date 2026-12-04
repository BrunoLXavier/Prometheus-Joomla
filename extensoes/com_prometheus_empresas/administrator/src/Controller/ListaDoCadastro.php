<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeLista;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das listas dos cadastros: desbloquear, inativar, reativar e excluir definitivamente (as três últimas vêm da
 * base da biblioteca, com o motivo e a permissão de cada uma). Toda outra tarefa herdada é recusada.
 */
abstract class ListaDoCadastro extends ControladorDeLista
{
    protected const string OPCAO = EmpresasComponent::OPCAO;

    /**
     * Modelo da ficha, que as tarefas com motivo usam para o check-out.
     */
    protected const string FICHA = '';

    /**
     * Tarefas que a lista aceita, em minúsculas (como o BaseController as registra).
     *
     * @var list<string>
     */
    protected const TAREFAS = ['checkin', 'inativar', 'reativar', 'excluirdefinitivamente'];

    /**
     * Ação da ACL de quem edita os registros da lista.
     */
    protected const string ACAO_DE_EDITAR = 'core.edit';

    /**
     * @param   string  $task  Tarefa pedida.
     *
     * @return  mixed
     */
    public function execute($task)
    {
        if (!\in_array(strtolower((string) $task), static::TAREFAS, true)) {
            $this->negar();
        }

        return parent::execute($task);
    }

    /**
     * Desbloqueia os marcados. Desbloquear o de outra pessoa exige ainda core.manage no com_checkin (FormModel).
     *
     * @return  bool
     */
    public function checkin()
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise(static::ACAO_DE_EDITAR, $this->option) && !$this->soOsProprios()) {
            $this->negar();
        }

        return parent::checkin();
    }

    /**
     * Quem não edita (o Leitor) solta só o check-out que é seu.
     */
    private function soOsProprios(): bool
    {
        $ids     = (array) $this->input->get('cid', [], 'int');
        $usuario = (int) $this->app->getIdentity()->id;
        $tabela  = $this->getModel()->getTable();

        foreach ($ids as $id) {
            if (!$tabela->load((int) $id) || (int) $tabela->checked_out !== $usuario) {
                return false;
            }
        }

        return $ids !== [];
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

    /**
     * @return  never
     *
     * @throws  NotAllowed
     */
    protected function negar(): never
    {
        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
