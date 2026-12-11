<?php

namespace Prometheus\Component\Colaboradores\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ColaboradorConferido;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PedidoDeColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ColaboradorRecusado;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do colaborador (RF-ORG-003, D-18, C34, RN-37). Antes de gravar, o ConferirColaborador: a conta de acesso só
 * muda pelo Administrador (de quem não é, a conta mudada no formulário é recusada), o nome vem da conta,
 * aptidão exige conta, uma área principal, valores ativos e nenhuma fila afetada reservada por outra pessoa. O
 * colaborador, o perfil e as filas gravam numa transação só. Só grava quem segura o check-out; inativo não se edita.
 */
class ColaboradorController extends ControladorDeFicha
{
    use RecusasDoColaborador;
    use BuscaDoColaborador;

    protected const string OPCAO = ColaboradoresComponent::OPCAO;

    protected const string LISTA = 'colaboradores';

    /**
     * O perfil conferido antes de gravar, que o postSaveHook grava na mesma transação.
     */
    private ?ColaboradorConferido $conferido = null;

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

        $componente = $this->componente();
        $podeConta  = $componente->podeLigarConta($this->app->getIdentity());
        $enviado    = $dados;

        try {
            $this->conferido = $componente->casos()->conferirColaborador()->executar(
                new PedidoDeColaborador($id, $dados, $dados, $podeConta),
                (int) $this->app->getIdentity()->id
            );

            return $this->gravar($dados, $key, $urlVar);
        } catch (FilaRecusada) {
            // Outra gravação mudou uma fila desta pessoa no meio: a ficha pede para gravar de novo, não reordenar.
            return $this->recusar(Text::_('COM_PROMETHEUS_COLABORADORES_ERRO_FILA_MUDOU_NA_FICHA'), $enviado, $id);
        } catch (ColaboradorRecusado | FilaReservada $e) {
            return $this->recusar($this->mensagemDaRecusa($e), $enviado, $id);
        }
    }

    /**
     * O perfil e as filas, na transação da gravação, com a auditoria da mudança.
     *
     * @param   BaseDatabaseModel     $model      Modelo da ficha.
     * @param   array<string, mixed>  $validData  Dados validados.
     *
     * @return  void
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        parent::postSaveHook($model, $validData);

        if ($this->conferido === null) {
            return;
        }

        $this->componente()->casos()->gravarPerfil()->executar(
            (int) $model->getState($model->getName() . '.id'),
            (int) $this->app->getIdentity()->id,
            $this->conferido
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

        if ($this->situacaoDe((int) ($data[$key] ?? 0)) === 'inativo') {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_COLABORADORES_ERRO_INATIVO'), 'error');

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
     * Grava o colaborador com o nome e a conta conferidos, o perfil e as filas numa transação: a recusa de uma fila
     * reservada (FilaReservada) ou mudada por outra gravação no meio (FilaRecusada) desfaz tudo.
     *
     * @param   array<string, mixed>  $dados  Dados enviados.
     */
    private function gravar(array $dados, ?string $key, ?string $urlVar): bool
    {
        $dados['nome']       = $this->conferido?->dados->nome ?? '';
        $dados['usuario_id'] = $this->conferido?->dados->contaId ?: '';
        $this->input->post->set('jform', $dados);

        $gravou = false;

        $this->componente()->casos()->transacao()->executar(
            function () use (&$gravou, $key, $urlVar): void {
                $gravou = parent::save($key, $urlVar);
            }
        );

        return $gravou;
    }

    /**
     * A permissão de gravar, conferida antes de qualquer regra do registro.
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

        if ($id > 0) {
            // O save do núcleo solta o id da sessão antes do postSaveHook; a ficha recusada continua aberta.
            $this->holdEditId($this->option . '.edit.' . $this->context, $id);
        }

        $this->setMessage($mensagem, 'error');
        $this->setRedirect($this->getRedirectUrlToItem($id ?: null, 'id'));

        return false;
    }

    private function situacaoDe(int $id): ?string
    {
        $tabela = $this->getModel()->getTable();

        return $id > 0 && $tabela->load($id) ? (string) $tabela->situacao : null;
    }

    private function componente(): ColaboradoresComponent
    {
        /** @var ColaboradoresComponent */
        return $this->app->bootComponent($this->option);
    }
}
