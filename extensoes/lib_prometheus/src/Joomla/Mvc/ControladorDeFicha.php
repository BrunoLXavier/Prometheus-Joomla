<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Ficha\RegraDaFicha;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base dos controladores de ficha dos componentes do Prometheus.
 * Fixa $option e $view_list pelas constantes da subclasse (ADR 0012): o MVC do Joomla deduziria a opção do
 * namespace (com_<capacidade>, sem o prefixo prometheus_). O bloqueio de edição da ficha vem do PosseDaFicha; o
 * registro que só se consulta abre sem ele (abreSoParaLeitura(), FichaSoLeitura).
 * Nenhuma ficha tem lote: o batchWorkflowStage() do núcleo mudaria o estágio sem a regra das transições.
 * O cadastro aberto pelo "Novo" do campo de relação (relacao=1 na janela) leva o pedido até a gravação e, salvo, vai à
 * leitura do registro com escolhido=1, que o devolve ao campo (BotoesDaRelacao, VisaoDeLeitura).
 */
abstract class ControladorDeFicha extends FormController implements RegraDaFicha
{
    use PosseDaFicha;

    /**
     * Opção do componente (com_prometheus_<capacidade>); a subclasse a declara.
     */
    protected const string OPCAO = '';

    /**
     * Visão da lista (o inflector do Joomla é inglês: "item" não vira "itens"); a subclasse a declara.
     */
    protected const string LISTA = '';

    /**
     * Tarefas que o FormController grava pelo save() sem passar pelo caminho da ficha: a cópia zera o id (a regra
     * do registro novo e o campo imutável ficam para trás), o item de menu e as associações não se usam aqui.
     */
    private const TAREFAS_RECUSADAS = ['save2copy', 'save2menu', 'editAssociations'];

    /**
     * @param   mixed  ...$argumentos  Os do construtor do FormController, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        $this->option    = ConstanteDaSubclasse::exigir(static::OPCAO, static::class);
        $this->view_list = ConstanteDaSubclasse::exigir(static::LISTA, static::class);

        parent::__construct(...$argumentos);

        foreach (self::TAREFAS_RECUSADAS as $tarefa) {
            $this->registerTask($tarefa, 'batch');
        }
    }

    /**
     * O registro que só se consulta (abreSoParaLeitura()) abre sem check-out e sem a conferência do core.edit do
     * núcleo, que a subclasse já fez; os outros, como o núcleo os abre.
     *
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function edit($key = null, $urlVar = null)
    {
        $id = (int) $this->input->getInt('id');

        if ($id <= 0 || !$this->abreSoParaLeitura($id)) {
            return parent::edit($key, $urlVar);
        }

        $this->holdEditId($this->option . '.edit.' . $this->context, $id);
        $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', null);
        $this->setRedirect($this->getRedirectUrlToItem($id, 'id'));

        return true;
    }

    /**
     * Se o registro abre só para leitura para quem pede (o inativo dos Cadastros, o contato anonimizado). Nenhum,
     * por padrão: a Base abre como sempre abriu.
     */
    protected function abreSoParaLeitura(int $id): bool
    {
        return false;
    }

    /**
     * A regra do edit(): o registro abre só para leitura (abreSoParaLeitura()) ou para edição (allowEdit(), que no
     * núcleo é o core.edit), e tem de existir. A recusa do allowEdit() não deixa mensagem na fila: aqui é só pergunta.
     */
    public function abreAFicha(int $id): bool
    {
        if ($id <= 0 || !$this->getModel()->getTable()->load($id)) {
            return false;
        }

        if ($this->abreSoParaLeitura($id)) {
            return true;
        }

        $fila = $this->app instanceof CMSApplication ? $this->app->getMessageQueue(true) : [];
        $abre = $this->allowEdit(['id' => $id], 'id');

        if ($this->app instanceof CMSApplication) {
            $this->app->getMessageQueue(true);

            foreach ($fila as $mensagem) {
                $this->app->enqueueMessage($mensagem['message'], $mensagem['type']);
            }
        }

        return $abre;
    }

    /**
     * @param   int|null  $recordId  Registro.
     * @param   string    $urlVar    Nome do id na URL.
     *
     * @return  string
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
    {
        return parent::getRedirectToItemAppend($recordId, $urlVar)
            . ($this->pedidoDaRelacao() ? '&relacao=1' . $this->preenchidos() : '');
    }

    /**
     * Os campos que a tela pediu já preenchidos no cadastro novo aberto pelo Novo (preencher[campo]=id), levados do add
     * ao formulário; o modelo do cadastro decide se os usa.
     */
    private function preenchidos(): string
    {
        $pedidos = $this->getTask() === 'add' ? (array) $this->input->get('preencher', [], 'array') : [];
        $url     = '';

        foreach ($pedidos as $campo => $valor) {
            if (\is_string($campo) && preg_match('/^[a-z_]+$/', $campo) && (int) $valor > 0) {
                $url .= '&preencher[' . $campo . ']=' . (int) $valor;
            }
        }

        return $url;
    }

    /**
     * A subclasse que sobrescreve chama este também, se o cadastro dela abre pelo Novo do campo de relação.
     *
     * @param   BaseDatabaseModel     $model      Modelo da ficha.
     * @param   array<string, mixed>  $validData  Dados validados.
     *
     * @return  void
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        if (!$this->pedidoDaRelacao() || $this->getTask() !== 'save') {
            return;
        }

        $id = (int) $model->getState($model->getName() . '.id');
        $this->setRedirect(Route::_(
            'index.php?option=' . $this->option . '&view=leitura&ficha=' . $this->view_item . '&id=' . $id
            . '&tmpl=component&escolhido=1',
            false
        ));
    }

    private function pedidoDaRelacao(): bool
    {
        return $this->input->getInt('relacao') === 1 && $this->input->getCmd('tmpl', '') === 'component';
    }

    /**
     * Recusa a tarefa de lote com 403 (o núcleo daria 500 sem a visão do lote), e também as TAREFAS_RECUSADAS.
     *
     * @param   mixed  $model  Modelo.
     *
     * @return  never
     *
     * @throws  NotAllowed
     */
    public function batch($model = null)
    {
        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
