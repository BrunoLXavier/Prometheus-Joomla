<?php

namespace Prometheus\Component\Colaboradores\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeLista;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista dos colaboradores: desbloquear, inativar, reativar e excluir definitivamente, cada uma com o motivo
 * e a permissão dela. As três com motivo mexem também nas filas (sai ao inativar e ao excluir, volta ao fim ao
 * reativar), na mesma transação; fila reservada por outra pessoa recusa o registro, e os outros do lote seguem. Toda
 * outra tarefa herdada é recusada.
 */
class ColaboradoresController extends ControladorDeLista
{
    use RecusasDoColaborador;

    protected const string OPCAO = ColaboradoresComponent::OPCAO;

    protected const string LISTA = 'colaboradores';

    protected const string CONTEXTO = ColaboradoresComponent::CONTEXTO;

    /**
     * Tarefas que a lista aceita, em minúsculas (como o BaseController as registra).
     */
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
     * Desbloqueia os marcados; quem não edita solta só o check-out que é seu. Desbloquear o de outra pessoa exige
     * ainda core.manage no com_checkin (FormModel).
     *
     * @return  bool
     */
    public function checkin()
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.edit', $this->option) && !$this->soOsProprios()) {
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
    public function getModel($name = 'Colaborador', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    protected function casoComMotivo(string $tarefa): CasoComMotivo
    {
        /** @var ColaboradoresComponent $componente */
        $componente = $this->app->bootComponent($this->option);

        return $componente->casos()->comMotivo($tarefa);
    }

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
}
