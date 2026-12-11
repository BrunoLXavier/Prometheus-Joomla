<?php

namespace Prometheus\Component\Contatos\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PedidoDeContato;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\EmpresasDoContato;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do contato (RD-04, manual 7.4). Antes de gravar: nome, finalidade, ao menos e-mail ou telefone, empresa sem
 * repetição e ligação nova só com empresa ativa; o contato e as empresas dele gravam numa transação só. Só grava quem
 * segura o check-out; o inativo e o anonimizado abrem só para leitura, sem check-out, e não se gravam (o inativo se
 * reativa antes). A aba Contatos da ficha da empresa abre o novo com a empresa (add&empresa_id=) e vincula um existente
 * (vincular). Os pedidos JSON: a busca do contato para o campo de relação.
 */
class ContatoController extends ControladorDeFicha
{
    use RecusasDoContato;
    use PedidosDoContato;

    protected const string OPCAO = ContatosComponent::OPCAO;

    protected const string LISTA = 'contatos';

    /**
     * As empresas conferidas antes de gravar, que o postSaveHook grava na mesma transação.
     */
    private ?EmpresasDoContato $empresas = null;

    /**
     * @return  bool
     */
    public function add()
    {
        if (!parent::add()) {
            return false;
        }

        $empresa = (int) $this->input->getInt('empresa_id');

        if ($empresa > 0) {
            $this->app->setUserState(
                $this->option . '.edit.' . $this->context . '.data',
                ['empresas' => ['empresas0' => ['empresa_id' => $empresa, 'cargo' => '']]]
            );
        }

        return true;
    }

    /**
     * Só leitura, para todo perfil que consulta contatos (core.manage): o anonimizado (RD-04), o inativo (decisão 1B)
     * e, para quem não edita o ativo (o Leitor), qualquer contato (especificação da entrega 2, "consultar: todos os
     * perfis internos"). A permissão de editar é a do núcleo, sem a recusa do inativo de allowEdit().
     */
    protected function abreSoParaLeitura(int $id): bool
    {
        $situacao = $this->situacaoDe($id);

        if ($situacao === null || !$this->app->getIdentity()->authorise('core.manage', $this->option)) {
            return false;
        }

        return $situacao !== 'ativo' || !parent::allowEdit(['id' => $id], 'id');
    }

    /**
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();

        $id    = (int) $this->input->getInt('id');
        $dados = (array) $this->input->post->get('jform', [], 'array');

        if (!$this->podeGravar($id, $dados)) {
            return false;
        }

        try {
            $this->empresas = $this->componente()->casos()->conferirContato()->executar(
                new PedidoDeContato($id, $dados, (array) ($dados['empresas'] ?? []))
            );
        } catch (ContatoRecusado $e) {
            return $this->recusar($this->mensagemDaRecusa($e), $dados, $id);
        }

        $gravou = false;

        $this->componente()->casos()->transacao()->executar(
            function () use (&$gravou, $key, $urlVar): void {
                $gravou = parent::save($key, $urlVar);
            }
        );

        return $gravou;
    }

    /**
     * As empresas do contato, na transação da gravação, com a auditoria da mudança.
     *
     * @param   BaseDatabaseModel     $model      Modelo da ficha.
     * @param   array<string, mixed>  $validData  Dados validados.
     *
     * @return  void
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        parent::postSaveHook($model, $validData);

        if ($this->empresas === null) {
            return;
        }

        $this->componente()->casos()->gravarLigacoes()->executar(
            (int) $model->getState($model->getName() . '.id'),
            (int) $this->app->getIdentity()->id,
            $this->empresas
        );
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        if (!parent::allowEdit($data, $key)) {
            return false;
        }

        $situacao = $this->situacaoDe((int) ($data[$key] ?? 0));

        if ($situacao === 'inativo' || $situacao === 'anonimizado') {
            $this->app->enqueueMessage(Text::_($situacao === 'inativo'
                ? 'COM_PROMETHEUS_CONTATOS_ERRO_INATIVO_NAO_SE_EDITA'
                : 'COM_PROMETHEUS_CONTATOS_ERRO_ANONIMIZADO'), 'error');

            return false;
        }

        return true;
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowSave($data, $key = 'id')
    {
        $id = (int) ($data[$key] ?? 0);

        if ($id === 0) {
            return $this->allowAdd($data);
        }

        $tabela = $this->getModel()->getTable();

        return $this->allowEdit($data, $key) && $tabela->load($id)
            && (int) $tabela->checked_out === (int) $this->app->getIdentity()->id;
    }

    /**
     * A permissão de gravar, conferida antes de qualquer regra do registro. O id é o da URL, o mesmo que o
     * FormController põe nos dados; a posse o PosseDaFicha confere depois, ao gravar.
     *
     * @param   array<string, mixed>  $dados  Dados enviados.
     */
    private function podeGravar(int $id, array $dados): bool
    {
        $pode = $id === 0 ? $this->allowAdd($dados) : $this->allowEdit(['id' => $id] + $dados, 'id');

        if (!$pode) {
            $this->setMessage(Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 'error');
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
        }

        return $pode;
    }

    /**
     * Recusa a gravação com a mensagem, guarda o digitado e volta à ficha.
     *
     * @param   array<string, mixed>  $digitado  O formulário enviado.
     */
    private function recusar(string $mensagem, array $digitado, int $id): bool
    {
        $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', $digitado);
        $this->setMessage($mensagem, 'error');
        $this->setRedirect($this->getRedirectUrlToItem($id ?: null, 'id'));

        return false;
    }

    private function situacaoDe(int $id): ?string
    {
        $tabela = $this->getModel()->getTable();

        return $id > 0 && $tabela->load($id) ? (string) $tabela->situacao : null;
    }

    private function componente(): ContatosComponent
    {
        /** @var ContatosComponent */
        return $this->app->bootComponent($this->option);
    }
}
