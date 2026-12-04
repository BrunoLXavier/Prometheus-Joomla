<?php

namespace Prometheus\Component\Contatos\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeLista;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista dos contatos: desbloquear, inativar, reativar, excluir definitivamente e anonimizar, cada uma com o
 * motivo e a permissão dela (a anonimização, só do Administrador). O contato ligado só a empresas inativas não se
 * reativa: sai do lote com a mensagem, e os outros seguem. Toda outra tarefa herdada é recusada.
 */
class ContatosController extends ControladorDeLista
{
    use RecusasDoContato;

    protected const string OPCAO = ContatosComponent::OPCAO;

    protected const string LISTA = 'contatos';

    protected const string CONTEXTO = ContatosComponent::CONTEXTO;

    /**
     * Tarefas que a lista aceita, em minúsculas (como o BaseController as registra).
     */
    private const TAREFAS = ['checkin', 'inativar', 'reativar', 'excluirdefinitivamente', 'anonimizar'];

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
     * Desbloqueia os marcados; quem não edita (o Leitor) solta só o check-out que é seu. Desbloquear o de outra pessoa
     * exige ainda core.manage no com_checkin (FormModel).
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

    public function anonimizar(): void
    {
        $this->executarComMotivo('anonimizar');
    }

    public function reativar(): void
    {
        $this->checkToken();

        $acoes = ContatosComponent::ACOES_COM_MOTIVO;

        if (!PermissaoComMotivo::pode('reativar', $this->app->getIdentity(), $this->option, $acoes)) {
            parent::reativar();

            return;
        }

        $conferir = $this->componente()->casos()->conferirReativacaoDoContato();
        $livres   = [];

        foreach ((array) $this->input->get('cid', [], 'int') as $id) {
            try {
                $conferir->executar((int) $id);
                $livres[] = (int) $id;
            } catch (ContatoRecusado $e) {
                $this->app->enqueueMessage(
                    Text::sprintf('COM_PROMETHEUS_CONTATOS_ERRO_NO_CONTATO', (int) $id, $this->mensagemDaRecusa($e)),
                    'error'
                );
            }
        }

        if ($livres === []) {
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=contatos', false));

            return;
        }

        $this->input->set('cid', $livres);
        parent::reativar();
    }

    /**
     * @param   string                $name    Modelo.
     * @param   string                $prefix  Prefixo.
     * @param   array<string, mixed>  $config  Configuração.
     *
     * @return  BaseDatabaseModel
     */
    public function getModel($name = 'Contato', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    /**
     * @return  array<string, string>
     */
    protected function acoesComMotivo(): array
    {
        return ContatosComponent::ACOES_COM_MOTIVO;
    }

    protected function casoComMotivo(string $tarefa): CasoComMotivo
    {
        return $tarefa === 'anonimizar' ? $this->componente()->casos()->anonimizar() : parent::casoComMotivo($tarefa);
    }

    protected function feitoComMotivo(string $tarefa): string
    {
        return $tarefa === 'anonimizar'
            ? 'COM_PROMETHEUS_CONTATOS_N_ITEMS_ANONIMIZADOS'
            : parent::feitoComMotivo($tarefa);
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

    private function componente(): ContatosComponent
    {
        /** @var ContatosComponent */
        return $this->app->bootComponent($this->option);
    }
}
