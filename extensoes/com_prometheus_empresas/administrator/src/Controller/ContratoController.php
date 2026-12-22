<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Component\Empresas\Administrator\Aplicacao\PedidoDeContrato;
use Prometheus\Component\Empresas\Administrator\Dominio\ContratoRecusado;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do contrato anterior (RF-ORG-004): criar e editar são de quem mantém contratos (prometheus.contrato_manter);
 * antes de gravar, a data não é futura, o número não se repete na empresa e origem entre os ativos e o contrato novo
 * só entra em empresa ativa. A aba da ficha da empresa abre o novo com a empresa (add&empresa_id=).
 */
class ContratoController extends FichaDoCadastro
{
    protected const string LISTA = 'contratos';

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
            $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', ['empresa_id' => $empresa]);
        }

        return true;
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

        $id     = (int) $this->input->getInt('id');
        $dados  = (array) $this->input->post->get('jform', [], 'array');

        if (!$this->podeGravar($id, $dados)) {
            return false;
        }

        try {
            $pedido = new PedidoDeContrato(
                (int) ($dados['empresa_id'] ?? 0),
                (string) ($dados['origem'] ?? ''),
                (string) ($dados['numero'] ?? ''),
                // No formato da tela (DataField); a que não vale sai com a mensagem do campo e o "→ Ir".
                DataNaTela::paraBancoOuRecusa(
                    (string) ($dados['data'] ?? ''),
                    Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_DATA_LABEL')
                )
            );
            $this->componente()->casos()->conferirContratoAnterior()->executar($id, $pedido);
        } catch (ContratoRecusado $e) {
            return $this->recusar($this->mensagem($e), $dados, $id);
        } catch (\DomainException $e) {
            // A data que não vale (DataNaTela); ContratoRecusado também é DomainException e vem antes.
            return $this->recusar($e->getMessage(), $dados, $id);
        }

        return parent::save($key, $urlVar);
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     *
     * @return  bool
     */
    protected function allowAdd($data = [])
    {
        return $this->app->getIdentity()->authorise(EmpresasComponent::ACAO_DO_CONTRATO, $this->option);
    }

    /**
     * Edita o ativo quem mantém os contratos anteriores (prometheus.contrato_manter) e tem a do núcleo.
     */
    protected function editaOAtivo(int $id): bool
    {
        return $this->app->getIdentity()->authorise(EmpresasComponent::ACAO_DO_CONTRATO, $this->option)
            && parent::editaOAtivo($id);
    }

    /**
     * @param   array<string, mixed>  $data  Dados.
     * @param   string                $key   Chave primária.
     *
     * @return  bool
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        return $this->app->getIdentity()->authorise(EmpresasComponent::ACAO_DO_CONTRATO, $this->option)
            && parent::allowEdit($data, $key);
    }

    private function mensagem(ContratoRecusado $e): string
    {
        if ($e->codigo === ContratoRecusado::NUMERO_REPETIDO) {
            // O contrato que já existe se consulta só para leitura, sem check-out (ADR 0018), como o CNPJ repetido.
            $link = Route::_(
                'index.php?option=' . $this->option . '&view=leitura&ficha=contrato&id=' . $e->contratoId,
                false
            );

            return Text::sprintf(
                'COM_PROMETHEUS_EMPRESAS_ERRO_NUMERO_REPETIDO',
                '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">'
                    . Text::_('COM_PROMETHEUS_EMPRESAS_ABRIR_CONTRATO') . '</a>'
            );
        }

        return Text::_(match ($e->codigo) {
            ContratoRecusado::DATA_FUTURA     => 'COM_PROMETHEUS_EMPRESAS_ERRO_DATA_FUTURA',
            ContratoRecusado::DATA_INVALIDA   => 'COM_PROMETHEUS_EMPRESAS_ERRO_DATA_INVALIDA',
            ContratoRecusado::EMPRESA_INATIVA => 'COM_PROMETHEUS_EMPRESAS_ERRO_EMPRESA_INATIVA',
            default                           => 'COM_PROMETHEUS_EMPRESAS_ERRO_SEM_EMPRESA',
        });
    }

    private function componente(): EmpresasComponent
    {
        /** @var EmpresasComponent */
        return $this->app->bootComponent($this->option);
    }
}
