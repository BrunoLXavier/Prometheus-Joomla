<?php

namespace Prometheus\Component\Empresas\Administrator\View\Empresa;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\Model\EmpresaModel;
use Prometheus\Component\Empresas\Administrator\View\FichaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da empresa (RF-ORG-001, 002, 005 a 007, RN-25): aba Dados com o aviso do CNPJ e o quadro "Registro" com a
 * empresa nova; abas Unidades e Contratos anteriores, da raiz; as abas das outras extensões (Contatos, Histórico).
 */
class HtmlView extends FichaDoCadastro
{
    protected const string FICHA         = 'empresa';
    protected const string LISTA         = 'empresas';
    protected const string CONTEXTO      = Contexto::EMPRESAS_EMPRESA;
    protected const string AVISO_INATIVO = 'COM_PROMETHEUS_EMPRESAS_EMPRESA_INATIVA_DESDE';
    protected const string TITULO_NOVO   = 'COM_PROMETHEUS_EMPRESAS_EMPRESA_NOVA';
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_EMPRESAS_EMPRESA_EDITAR';

    public const string ROTULO_INATIVADO = 'COM_PROMETHEUS_EMPRESAS_INATIVADA_EM';

    /**
     * @var list<object>
     */
    public array $unidades = [];

    /**
     * @var list<object>
     */
    public array $contratos = [];

    /**
     * Empresa nova (RN-25); null sem o parâmetro vigente.
     *
     * @var array{nova: bool, contrato: string|null, anos: int}|null
     */
    public ?array $empresaNova = null;

    /** Outra recusa do cálculo da empresa nova (não a falta do parâmetro), com a mensagem dela. */
    public string $recusaDaEmpresaNova = '';

    /**
     * Endereços dos pedidos JSON da ficha (aviso do CNPJ e segmento da CNAE), com o token.
     *
     * @var array{aviso: string, segmento: string}
     */
    public array $pedidos = ['aviso' => '', 'segmento' => ''];

    protected function prepararDados(): void
    {
        $token         = '&format=json&' . Session::getFormToken() . '=1';
        $base          = 'index.php?option=' . EmpresasComponent::OPCAO . '&task=empresa.';
        $this->pedidos = [
            'aviso'    => Route::_($base . 'aviso' . $token, false),
            'segmento' => Route::_($base . 'segmento' . $token, false),
        ];

        $this->getDocument()->getWebAssetManager()->getRegistry()->addExtensionRegistryFile(EmpresasComponent::OPCAO);
        $this->getDocument()->getWebAssetManager()->useScript('com_prometheus_empresas.empresa');

        if (empty($this->item->id)) {
            return;
        }

        /** @var EmpresaModel $model */
        $model             = $this->getModel();
        $this->unidades    = $model->empresasDaRaiz((string) $this->item->raiz);
        $this->contratos   = $model->contratosDaRaiz((string) $this->item->raiz);

        try {
            $this->empresaNova = $this->componente()->empresaNova((string) $this->item->raiz);
        } catch (\DomainException $e) {
            $this->recusaDaEmpresaNova = $e->getMessage();
        }
    }

    /**
     * Na matriz ativa, "Nova unidade desta matriz" para quem cria empresas (RF-ORG-002); "Novo contrato anterior"
     * para quem mantém contratos, com a empresa ativa (RF-ORG-004).
     */
    protected function botoesProprios(Toolbar $toolbar): void
    {
        $usuario = $this->getCurrentUser();
        $ativa   = ($this->item->situacao ?? '') === 'ativo';

        if (empty($this->item->id) || !$ativa) {
            return;
        }

        $matriz = $this->item->ordem === EmpresasComponent::ORDEM_DA_MATRIZ;

        if ($matriz && $usuario->authorise('core.create', EmpresasComponent::OPCAO)) {
            $toolbar->standardButton('nova-unidade', 'COM_PROMETHEUS_EMPRESAS_NOVA_UNIDADE', 'empresa.novaUnidade')
                ->icon('icon-plus');
        }

        if ($usuario->authorise(EmpresasComponent::ACAO_DO_CONTRATO, EmpresasComponent::OPCAO)) {
            $toolbar->standardButton('novo-contrato', 'COM_PROMETHEUS_EMPRESAS_NOVO_CONTRATO', 'empresa.novoContrato')
                ->icon('icon-plus');
        }

        // Inativar da ficha (mockup): a tarefa da lista, com o diálogo do motivo e o cid[] oculto da ficha.
        if (PermissaoComMotivo::pode('inativar', $usuario, EmpresasComponent::OPCAO)) {
            $toolbar->standardButton('inativar', 'COM_PROMETHEUS_EMPRESAS_INATIVAR', 'empresas.inativar')
                ->icon('icon-unpublish');
            $this->comMotivo = true;
        }
    }

    public function nomeDoRegistro(): string
    {
        return (string) $this->item->razao_social;
    }

    private function componente(): EmpresasComponent
    {
        /** @var EmpresasComponent */
        return Factory::getApplication()->bootComponent(EmpresasComponent::OPCAO);
    }

    /**
     * Link de uma aba para outra ficha, pela tarefa que devolve esta antes (EmpresaController::abrirUnidade e
     * abrirContrato).
     */
    public function linkDeSaida(string $tarefa, int $alvo): string
    {
        return Route::_($this->enderecoDeSaida($tarefa, $alvo));
    }

    /**
     * O mesmo link, como endereço interno (index.php?...), para o layout prometheus.registro.link da biblioteca.
     */
    public function enderecoDeSaida(string $tarefa, int $alvo): string
    {
        return 'index.php?option=' . EmpresasComponent::OPCAO . '&task=empresa.' . $tarefa . '&id='
            . (int) $this->item->id . '&alvo=' . $alvo . '&' . Session::getFormToken() . '=1';
    }
}
