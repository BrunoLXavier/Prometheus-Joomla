<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Biblioteca\Joomla\Mvc\MensagemDaRecusa;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeCancelamento;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeVigencia;
use Prometheus\Component\Regras\Administrator\Dominio\RenovacaoAnual;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\Model\ParametroModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do parâmetro (RD-07, RF-REG-001): editar é agendar uma vigência nova ou cancelar a agendada, pelos casos de uso
 * (o parâmetro em si não se cria nem se altera pela tela: existe porque o código o lê). Exige core.edit, como a
 * edição; o caso de uso exige o bloqueio de quem age.
 */
class ParametroController extends FichaDasRegras
{
    protected const string LISTA = 'parametros';

    /**
     * @param   array<string, mixed>  $data  Dados.
     *
     * @return  bool
     */
    protected function allowAdd($data = [])
    {
        return false;
    }

    /**
     * Salvar e Aplicar: agenda a vigência nova. Recusada, volta à ficha com o que foi digitado. Sem a posse (venceu ou
     * foi encerrada), só segue se ninguém alterou nem pegou o parâmetro (RF-BAS-005).
     *
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();

        $id = $this->exigirEdicao();

        if (!$this->retomarPosse($id)) {
            return false;
        }

        $dados  = (array) $this->input->post->get('jform', [], 'array');
        $estado = $this->option . '.edit.parametro.data';

        $this->app->setUserState($estado, $dados);
        $erro = $this->agendar($id, $dados);

        if ($erro !== null) {
            $this->setMessage($erro, 'error');
            $this->setRedirect($this->paraAFicha($id));

            return false;
        }

        $this->app->setUserState($estado, null);
        $this->setMessage(Text::_('COM_PROMETHEUS_REGRAS_VIGENCIA_AGENDADA'));

        if ($this->getTask() !== 'save') {
            $this->setRedirect($this->paraAFicha($id));

            return true;
        }

        /** @var ParametroModel $modelo */
        $modelo = $this->getModel();
        $modelo->checkin($id);
        $this->releaseEditId($this->option . '.edit.parametro', $id);
        $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));

        return true;
    }

    /**
     * Cancela a vigência agendada escolhida no formulário de cancelar da ficha, com o motivo. Pede a posse como o
     * Salvar, a mesma que o caso de uso exige.
     */
    public function cancelarVigencia(): bool
    {
        $this->checkToken();

        $id = $this->exigirEdicao();

        if (!$this->retomarPosse($id)) {
            return false;
        }

        $dados = (array) $this->input->post->get('cancelamento', [], 'array');
        $this->setRedirect($this->paraAFicha($id));
        $this->app->setUserState(RegrasComponent::CANCELAMENTO_DIGITADO, $dados);

        if ($this->recusouVazios($dados)) {
            return false;
        }

        try {
            /** @var RegrasComponent $regras */
            $regras = $this->app->bootComponent($this->option);
            $anual  = $regras->cancelarVigencia()->executar(new PedidoDeCancelamento(
                $id,
                (int) ($dados['vigencia'] ?? 0),
                (int) $this->app->getIdentity()->id,
                (string) ($dados['motivo'] ?? '')
            ));
        } catch (\DomainException $e) {
            $this->setMessage(MensagemDaRegra::de($e), 'error');

            return false;
        }

        $this->app->setUserState(RegrasComponent::CANCELAMENTO_DIGITADO, null);
        $this->setMessage(MensagemDaRegra::doCancelamento($anual));

        return true;
    }

    /**
     * O botão não usa a validação do navegador: o campo vazio volta daqui, com o rótulo para o "→ Ir".
     *
     * @param   array<string, mixed>  $dados  O formulário do cancelamento.
     */
    private function recusouVazios(array $dados): bool
    {
        $faltas = [];

        if ((int) ($dados['vigencia'] ?? 0) === 0) {
            $faltas[] = 'COM_PROMETHEUS_REGRAS_CAMPO_VIGENCIA_A_CANCELAR_LABEL';
        }

        if (trim((string) ($dados['motivo'] ?? '')) === '') {
            $faltas[] = 'COM_PROMETHEUS_REGRAS_CAMPO_MOTIVO_DO_CANCELAMENTO_LABEL';
        }

        foreach ($faltas as $rotulo) {
            $this->app->enqueueMessage(MensagemDaRecusa::campoVazio(Text::_($rotulo)), 'error');
        }

        return $faltas !== [];
    }

    /**
     * @param   array<string, mixed>  $dados  O formulário da vigência nova.
     *
     * @return  string|null  A mensagem da recusa; null se agendou.
     */
    private function agendar(int $id, array $dados): ?string
    {
        /** @var ParametroModel $modelo */
        $modelo  = $this->getModel();
        $validos = $this->validar($modelo, $dados);

        if (\is_string($validos)) {
            return $validos;
        }

        $inicio = DataNaTela::dia((string) $validos['inicio'], $this->fusoDoInicio($modelo, $id));

        if ($inicio === null) {
            return Text::_('COM_PROMETHEUS_REGRAS_ERRO_DATA_FORMATO');
        }

        try {
            $tipo   = TipoDoParametro::from($modelo->tipo($id));
            $valor  = (string) $validos['valor'];
            $pedido = new PedidoDeVigencia($id, (int) $this->app->getIdentity()->id, new Vigencia(
                $tipo->numeroNoIdioma() ? NumeroNoIdioma::paraDecimal($valor) : $valor,
                $inicio,
                null,
                (string) $validos['motivo']
            ));
            /** @var RegrasComponent $regras */
            $regras = $this->app->bootComponent($this->option);
            $regras->agendarVigencia()->executar($pedido);
        } catch (\DomainException $e) {
            return MensagemDaRegra::de($e);
        } catch (\ValueError | \Exception $e) {
            Log::add($e->getMessage(), Log::ERROR, RegrasComponent::OPCAO);

            return Text::_('COM_PROMETHEUS_REGRAS_ERRO_INESPERADO');
        }

        return null;
    }

    /**
     * @param   array<string, mixed>  $dados  O formulário da vigência nova.
     *
     * @return  array<string, mixed>|string  Os dados filtrados e válidos, ou a mensagem da recusa.
     */
    private function validar(ParametroModel $modelo, array $dados): array|string
    {
        $form = $modelo->getForm($dados, false);

        if (!$form instanceof Form) {
            return Text::_('JERROR_AN_ERROR_HAS_OCCURRED');
        }

        $validos = $form->process($dados);

        return \is_array($validos) ? $validos : self::errosDoFormulario($form);
    }

    /**
     * O fuso em que o dia do início se lê: o de America/Sao_Paulo no parâmetro que vale por ano civil (o ano é o de
     * Brasília, RenovacaoAnual); nos outros, o de quem agenda: o do perfil, ou o do site se o do perfil não vale.
     */
    private function fusoDoInicio(ParametroModel $modelo, int $id): \DateTimeZone
    {
        if ($modelo->renovacaoAnual($id)) {
            return new \DateTimeZone(RenovacaoAnual::FUSO);
        }

        $site = (string) $this->app->get('offset', 'UTC');

        foreach ([(string) $this->app->getIdentity()->getParam('timezone', ''), $site] as $nome) {
            try {
                return new \DateTimeZone($nome);
            } catch (\Exception) {
                continue;
            }
        }

        return new \DateTimeZone('UTC');
    }

    private static function errosDoFormulario(Form $form): string
    {
        $mensagens = array_map(
            fn (\Throwable $erro): string => htmlspecialchars($erro->getMessage(), ENT_QUOTES, 'UTF-8'),
            $form->getErrors()
        );

        return implode('<br>', $mensagens);
    }

    /**
     * O parâmetro da ficha, que quem age precisa poder editar (core.edit) e ter aberto pela tarefa edit.
     */
    private function exigirEdicao(): int
    {
        $id = $this->input->getInt('id');

        if (!$this->allowEdit(['id' => $id]) || !$this->checkEditId($this->option . '.edit.parametro', $id)) {
            $this->negar();
        }

        return $id;
    }

    private function paraAFicha(int $id): string
    {
        return Route::_('index.php?option=' . $this->option . '&view=parametro&layout=edit&id=' . $id, false);
    }
}
