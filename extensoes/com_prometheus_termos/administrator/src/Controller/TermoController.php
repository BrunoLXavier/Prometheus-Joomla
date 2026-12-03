<?php

namespace Prometheus\Component\Termos\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Termos\Administrator\Aplicacao\PedidoDeTermo;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoRecusado;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do termo (RF-I18N-006). O FormController confere core.create e core.edit e faz o check-out em edit(); o
 * PosseDaFicha exige o bloqueio de quem grava. Antes de gravar, o caso de uso ConferirTermo recusa o sinônimo sem letra
 * e o texto que usa um sinônimo proibido; depois de gravar os campos pelo ciclo nativo, GravarSinonimos grava e audita
 * os sinônimos, e a ficha avisa os outros termos que já usam um sinônimo novo (PEN-189).
 */
class TermoController extends ControladorDeFicha
{
    protected const string OPCAO = TermosComponent::OPCAO;

    protected const string LISTA = 'termos';

    private const IDIOMAS = ['pt-BR' => 'pt_br', 'en-US' => 'en_us', 'es-ES' => 'es_es'];

    /**
     * Os sinônimos conferidos do pedido, que o postSaveHook grava.
     */
    private ?Sinonimos $sinonimos = null;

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

        try {
            $this->sinonimos = $this->componente()->conferirTermo()->executar($this->pedido($id, $dados));
        } catch (TermoRecusado $e) {
            $this->app->setUserState($this->option . '.edit.termo.data', $dados);
            $this->setMessage(MensagemDoTermo::doTermo($e), 'error');
            $this->setRedirect(Route::_(
                'index.php?option=' . $this->option . '&view=termo' . $this->getRedirectToItemAppend($id, 'id'),
                false
            ));

            return false;
        }

        return parent::save($key, $urlVar);
    }

    /**
     * Sem lote: recusa com 403 (o núcleo daria 500).
     *
     * @param   mixed  $model  Modelo.
     *
     * @return  never
     */
    public function batch($model = null)
    {
        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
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

        $tabela = $this->getModel()->getTable();

        if ($tabela->load((int) ($data[$key] ?? 0)) && $tabela->situacao === Situacao::Inativo->value) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_TERMOS_ERRO_INATIVO_NAO_SE_EDITA'), 'error');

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
     * Grava os sinônimos já conferidos e avisa os termos afetados pelos novos.
     *
     * @param   BaseDatabaseModel     $model      Modelo da ficha.
     * @param   array<string, mixed>  $validData  Dados gravados.
     *
     * @return  void
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        $id         = (int) $model->getState('termo.id');
        $componente = $this->componente();

        if ($id === 0 || $this->sinonimos === null) {
            return;
        }

        $usuario = (int) $this->app->getIdentity()->id;
        $ganhos  = $componente->gravarSinonimos()->executar($id, $this->sinonimos, $usuario);
        AvisoDosAfetados::enfileirar($this->app, $componente->termosAfetados()->por($id, $ganhos));
    }

    /**
     * @param   array<string, mixed>  $dados  O que a ficha enviou.
     */
    private function pedido(int $id, array $dados): PedidoDeTermo
    {
        $termos    = [];
        $sinonimos = [];

        foreach (self::IDIOMAS as $idioma => $sufixo) {
            $termos[$idioma]    = trim((string) ($dados['termo_' . $sufixo] ?? ''));
            $sinonimos[$idioma] = (string) ($dados['sinonimos_' . $sufixo] ?? '');
        }

        return new PedidoDeTermo($id, $termos, trim((string) ($dados['definicao'] ?? '')), $sinonimos);
    }

    private function componente(): TermosComponent
    {
        /** @var TermosComponent $componente */
        $componente = $this->app->bootComponent($this->option);

        return $componente;
    }
}
