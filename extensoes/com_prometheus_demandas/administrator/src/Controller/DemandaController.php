<?php

namespace Prometheus\Component\Demandas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Component\Demandas\Administrator\Aplicacao\NovaDemanda;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;
use Prometheus\Component\Demandas\Administrator\Extension\EmpresaDaDemanda;
use Prometheus\Component\Demandas\Administrator\Extension\Mensagens;
use Prometheus\Component\Demandas\Administrator\Model\DemandaModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Registrar demanda (RF-PRO-001, RF-DEM-001, 002, 007): o formulário valida os campos, o caso de uso confere a porta,
 * a anterior e a data, e grava a demanda, a prospecção em Triagem (Líder = quem registra, ou o escolhido por quem não
 * tem colaborador ativo) e, se veio, a resposta do questionário, juntas ou nenhuma. Tudo com core.create.
 */
class DemandaController extends ControladorDeFicha
{
    protected const string OPCAO = DemandasComponent::OPCAO;

    protected const string LISTA = 'demanda';

    /** A data do contato é um dia no horário de Brasília. */
    private const FUSO = 'America/Sao_Paulo';

    /**
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();
        $this->exigirPermissao();

        $dados   = (array) $this->input->post->get('jform', [], 'array');
        $modelo  = $this->getModel();
        $validos = $modelo instanceof DemandaModel ? $modelo->validate($modelo->getForm($dados, false), $dados) : false;

        if ($validos === false) {
            foreach ($modelo->getErrors() as $erro) {
                $this->app->enqueueMessage($erro instanceof \Throwable ? $erro->getMessage() : (string) $erro, 'error');
            }

            return $this->voltar($dados, '', '');
        }

        $id = $this->registrar($validos, $dados);

        if ($id === 0) {
            return false;
        }

        $this->app->setUserState($this->option . '.edit.demanda.data', null);
        $this->app->setUserState($this->option . '.questionario.registro', null);
        $destino = $this->getTask() === 'save2new'
            ? 'index.php?option=' . $this->option . '&task=demanda.add'
            : 'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . $id;
        $this->setRedirect(Route::_($destino, false), Text::_('COM_PROMETHEUS_DEMANDAS_REGISTRADA'));

        return true;
    }

    /**
     * @param   string|null  $key  Chave primária.
     *
     * @return  bool
     */
    public function cancel($key = null)
    {
        $this->app->setUserState($this->option . '.edit.demanda.data', null);
        $this->app->setUserState($this->option . '.questionario.registro', null);
        $this->setRedirect(Route::_('index.php?option=com_prometheus_prospeccoes&view=prospeccoes', false));

        return true;
    }

    /**
     * A UF, o porte e as prospecções da mesma raiz do CNPJ da empresa escolhida, em JSON, para o bloco da empresa.
     */
    public function anteriores(): void
    {
        $this->checkToken('get');
        $this->exigirPermissao();

        echo new JsonResponse(EmpresaDaDemanda::bloco($this->input->getInt('empresa', 0)));
        $this->app->close();
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     *
     * @return  bool
     */
    protected function allowAdd($data = [])
    {
        return $this->app->getIdentity()->authorise('core.create', $this->option);
    }

    /**
     * A demanda não se edita depois de registrada: a prospecção é que segue.
     *
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        return false;
    }

    /**
     * Confere a data e chama o caso de uso; a recusa volta ao formulário.
     *
     * @param   array<string, mixed>  $validos  Os campos validados.
     * @param   array<string, mixed>  $dados    O que veio do formulário.
     *
     * @return  int  A prospecção criada; 0 na recusa.
     */
    private function registrar(array $validos, array $dados): int
    {
        $data = trim((string) ($validos['data_contato'] ?? ''));

        if ($data !== '' && $this->dia($data) === null) {
            $this->voltar($dados, Text::sprintf(
                'JLIB_FORM_VALIDATE_FIELD_INVALID',
                Text::_('COM_PROMETHEUS_DEMANDAS_CAMPO_DATA_CONTATO_LABEL')
            ), 'error');

            return 0;
        }

        try {
            $id = $this->componente()->casos()->registrarDemanda()->executar(
                $this->novaDemanda($validos, $dados),
                (int) $this->app->getIdentity()->id,
                (int) ($dados['lider_id'] ?? 0)
            );
        } catch (DemandaRecusada $e) {
            $this->voltar($dados, Mensagens::de($e), 'error');

            return 0;
        } catch (\DomainException $e) {
            $this->voltar($dados, $e->getMessage(), 'error');

            return 0;
        }

        return $id;
    }

    /**
     * @param   array<string, mixed>  $validos  Os campos validados.
     * @param   array<string, mixed>  $dados    O que veio (as respostas do questionário, em JSON).
     */
    private function novaDemanda(array $validos, array $dados): NovaDemanda
    {
        $nova = new NovaDemanda(
            (int) ($validos['empresa_id'] ?? 0),
            (string) ($validos['porta_entrada'] ?? ''),
            (int) ($validos['prospeccao_anterior_id'] ?? 0)
        );
        $respostas = json_decode((string) ($dados['respostas'] ?? ''), true);
        $respostas = \is_array($respostas) ? $respostas : [];

        $nova->dataDoContato = $this->dia(trim((string) ($validos['data_contato'] ?? '')));
        $nova->descricao     = trim((string) ($validos['descricao'] ?? ''));
        $nova->pessoas       = array_values((array) ($validos['pessoas'] ?? []));
        $nova->versao        = (int) ($respostas['versao'] ?? 0);
        $nova->escolhas      = array_map('intval', (array) ($respostas['escolhas'] ?? []));

        return $nova;
    }

    /**
     * O dia do contato, como o calendário o envia (AAAA-MM-DD, às vezes com a hora); null vazio ou fora do formato.
     */
    private function dia(string $data): ?\DateTimeImmutable
    {
        $dia = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($data, 0, 10), new \DateTimeZone(self::FUSO));

        return $dia !== false && $dia->format('Y-m-d') === substr($data, 0, 10) ? $dia : null;
    }

    /**
     * A recusa volta ao formulário com o digitado (e as respostas do questionário, se vieram).
     *
     * @param   array<string, mixed>  $dados  O que veio do formulário.
     */
    private function voltar(array $dados, string $mensagem, string $tipo): bool
    {
        $this->app->setUserState($this->option . '.edit.demanda.data', $dados);
        $this->setRedirect(
            Route::_('index.php?option=' . $this->option . '&view=demanda&layout=edit', false),
            $mensagem === '' ? null : $mensagem,
            $tipo === '' ? 'message' : $tipo
        );

        return false;
    }

    /**
     * @throws  \Exception  403 sem core.create.
     */
    private function exigirPermissao(): void
    {
        if (!$this->allowAdd()) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function componente(): DemandasComponent
    {
        /** @var DemandasComponent */
        return $this->app->bootComponent($this->option);
    }
}
