<?php

namespace Prometheus\Component\Poc\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\MVC\Model\FormModel;
use Prometheus\Biblioteca\Joomla\Fluxo\TransicaoComHistorico;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Component\Poc\Administrator\Aplicacao\ComandoMudarSituacao;
use Prometheus\Component\Poc\Administrator\Dominio\RegraViolada;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do item. O FormController confere core.create e core.edit e faz o check-out em edit().
 */
class ItemController extends ControladorDeFicha
{
    /**
     * Código de recusa do domínio → chave de idioma.
     */
    private const MENSAGENS = [
        RegraViolada::ITEM_NAO_ENCONTRADO          => 'COM_PROMETHEUS_POC_ERRO_ITEM_NAO_ENCONTRADO',
        RegraViolada::ITEM_SEM_BLOQUEIO_DO_USUARIO => 'COM_PROMETHEUS_POC_ERRO_ITEM_SEM_BLOQUEIO_DO_USUARIO',
        RegraViolada::TRANSICAO_RECUSADA           => 'COM_PROMETHEUS_POC_ERRO_TRANSICAO_RECUSADA',
    ];

    protected const string OPCAO = PocComponent::OPCAO;

    protected const string LISTA = 'itens';

    /**
     * Transição pedida na ficha, guardada até a gravação dar certo.
     */
    private int $transicaoPendente = 0;

    /**
     * Chave de idioma da recusa da transição, se houve.
     */
    private ?string $recusa = null;

    /**
     * Só grava quem segura o check-out: o núcleo não confere isso ao salvar.
     *
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowSave($data, $key = 'id')
    {
        if (!parent::allowSave($data, $key)) {
            return false;
        }

        $id = (int) ($data[$key] ?? 0);

        if ($id === 0) {
            return true;
        }

        $tabela = $this->getModel()->getTable();

        return $tabela->load($id) && (int) $tabela->checked_out === (int) $this->app->getIdentity()->id;
    }

    /**
     * Tira a transição dos dados gravados; ela só roda depois da gravação bem-sucedida.
     *
     * @param   BaseDatabaseModel     $model      Modelo.
     * @param   array<string, mixed>  $validData  Dados validados.
     *
     * @return  array<string, mixed>
     */
    protected function preSaveHook(BaseDatabaseModel $model, array $validData = []): array
    {
        $this->transicaoPendente = (int) ($validData['transition'] ?? 0);
        unset($validData['transition']);

        return $validData;
    }

    /**
     * O FormController::save() faz o check-in logo depois de gravar. A transição roda aqui: com a gravação
     * já feita e o bloqueio ainda de quem age, que o caso de uso exige.
     *
     * @param   BaseDatabaseModel  $model     Modelo.
     * @param   int                $recordId  Item.
     * @param   string             $urlVar    Variável do id na URL.
     *
     * @return  bool
     */
    protected function attemptCheckin(BaseDatabaseModel $model, $recordId, $urlVar): bool
    {
        if ($this->transicaoPendente !== 0) {
            $this->mudarSituacao((int) $recordId, $this->transicaoPendente);
            $this->transicaoPendente = 0;
        }

        return parent::attemptCheckin($model, $recordId, $urlVar);
    }

    /**
     * Gravação mantida e transição recusada: volta à ficha, de novo bloqueada por quem age, com o erro.
     *
     * @param   BaseDatabaseModel     $model      Modelo.
     * @param   array<string, mixed>  $validData  Dados validados.
     *
     * @return  void
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        // O check-out de volta é do FormModel; o modelo desta ficha é sempre um.
        if ($this->recusa === null || !$model instanceof FormModel) {
            return;
        }

        $id = (int) $validData['id'];

        // A regra das transições já disse por que recusou; a mensagem genérica só confundiria.
        if (!TransicaoComHistorico::recusaAvisada()) {
            $this->app->enqueueMessage(Text::_($this->recusa), 'error');
        }
        $this->holdEditId($this->option . '.edit.' . $this->context, $id);
        $model->checkout($id);
        $this->setRedirect($this->getRedirectUrlToItem($id, 'id'));
    }

    /**
     * @param   int  $id         Item.
     * @param   int  $transicao  Transição pedida.
     *
     * @return  void
     */
    private function mudarSituacao(int $id, int $transicao): void
    {
        $comando = new ComandoMudarSituacao($id, $transicao, (int) $this->app->getIdentity()->id);

        /** @var PocComponent $componente */
        $componente = $this->app->bootComponent($this->option);

        try {
            $componente->mudarSituacao()->executar($comando);
        } catch (RegraViolada $e) {
            $this->recusa = self::MENSAGENS[$e->codigo];
        }
    }
}
