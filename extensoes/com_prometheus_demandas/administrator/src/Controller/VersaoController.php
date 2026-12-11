<?php

namespace Prometheus\Component\Demandas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;
use Prometheus\Component\Demandas\Administrator\Extension\FormularioDaVersao;
use Prometheus\Component\Demandas\Administrator\Extension\Mensagens;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Versões do questionário (RF-DEM-008): "Nova versão" cria o rascunho como cópia da versão em uso; o rascunho se
 * edita com o bloqueio de edição e se grava pelo caso de uso; "Publicar esta versão" grava e publica, arquivando a
 * anterior. Tudo com prometheus.questionario; a publicada e a arquivada só se consultam.
 */
class VersaoController extends ControladorDeFicha
{
    protected const string OPCAO = DemandasComponent::OPCAO;

    protected const string LISTA = 'versoes';

    /**
     * "Nova versão": cria o rascunho e o abre para edição.
     *
     * @return  bool
     */
    public function add()
    {
        $this->checkToken();
        $this->exigirPermissao();

        try {
            $id = $this->componente()->casos()->criarRascunho()->executar($this->usuario());
        } catch (DemandaRecusada $e) {
            $this->setRedirect($this->lista(), Mensagens::de($e), 'error');

            return false;
        }

        $this->setRedirect(Route::_(
            'index.php?option=' . $this->option . '&task=' . $this->context . '.edit&id=' . $id,
            false
        ));

        return true;
    }

    /**
     * Grava o rascunho (Salvar ou Salvar e fechar) pelo caso de uso.
     *
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();
        $this->exigirPermissao();

        $id = $this->input->getInt('id', 0);

        if (!$this->gravar($id)) {
            return false;
        }

        $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', null);

        if ($this->getTask() === 'apply') {
            $this->setRedirect($this->ficha($id), Text::_('COM_PROMETHEUS_DEMANDAS_VERSAO_GRAVADA'));

            return true;
        }

        $this->soltar($id);
        $this->setRedirect($this->lista(), Text::_('COM_PROMETHEUS_DEMANDAS_VERSAO_GRAVADA'));

        return true;
    }

    /**
     * "Publicar esta versão": grava o que está na tela e publica; a versão em uso passa a arquivada.
     */
    public function publicar(): bool
    {
        $this->checkToken();
        $this->exigirPermissao();

        $id = $this->input->getInt('id', 0);

        if (!$this->gravar($id)) {
            return false;
        }

        try {
            $this->componente()->casos()->publicarVersao()->executar($id, $this->usuario());
        } catch (DemandaRecusada $e) {
            $this->setRedirect($this->ficha($id), Mensagens::de($e), 'error');

            return false;
        }

        $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', null);
        $this->soltar($id);
        $this->setRedirect($this->lista(), Text::_('COM_PROMETHEUS_DEMANDAS_VERSAO_PUBLICADA'));

        return true;
    }

    /**
     * A versão publicada ou arquivada abre para consulta, sem check-out.
     */
    protected function abreSoParaLeitura(int $id): bool
    {
        return $this->componente()->casos()->questionario()->versao($id)?->rascunho() === false;
    }

    /**
     * @param   int|null  $recordId  Registro.
     * @param   string    $urlVar    Nome do id na URL.
     *
     * @return  string
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
    {
        $leitura = $recordId > 0 && $this->abreSoParaLeitura((int) $recordId) ? '&layout=leitura' : '';

        return parent::getRedirectToItemAppend($recordId, $urlVar) . $leitura;
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     *
     * @return  bool
     */
    protected function allowAdd($data = [])
    {
        return $this->app->getIdentity()->authorise('prometheus.questionario', $this->option);
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        return $this->allowAdd($data);
    }

    /**
     * A posse viva de quem grava e o rascunho pelo caso de uso; a recusa volta à ficha com o digitado.
     */
    private function gravar(int $id): bool
    {
        $dados = (array) $this->input->post->get('jform', [], 'array');

        if ($id <= 0 || !$this->retomarPosse($id)) {
            return false;
        }

        try {
            $this->componente()->casos()->gravarRascunho()->executar(
                $id,
                FormularioDaVersao::perguntas($dados),
                $this->usuario()
            );
        } catch (DemandaRecusada $e) {
            $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', $dados);
            $this->setRedirect($this->ficha($id), Mensagens::de($e), 'error');

            return false;
        }

        return true;
    }

    /**
     * @throws  \Exception  403 sem prometheus.questionario.
     */
    private function exigirPermissao(): void
    {
        if (!$this->allowAdd()) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function soltar(int $id): void
    {
        $this->attemptCheckin($this->getModel(), $id, 'id');
        $this->releaseEditId($this->option . '.edit.' . $this->context, $id);
    }

    private function ficha(int $id): string
    {
        return Route::_('index.php?option=' . $this->option . '&view=versao&layout=edit&id=' . $id, false);
    }

    private function lista(): string
    {
        return Route::_('index.php?option=' . $this->option . '&view=versoes', false);
    }

    private function usuario(): int
    {
        return (int) $this->app->getIdentity()->id;
    }

    private function componente(): DemandasComponent
    {
        /** @var DemandasComponent */
        return $this->app->bootComponent($this->option);
    }
}
