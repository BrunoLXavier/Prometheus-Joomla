<?php

namespace Prometheus\Component\Empresas\Administrator\View;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Joomla\Mvc\FichaSoLeitura;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\Model\FichaDoCadastro as ModeloDaFicha;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das fichas das Empresas: formulário, quadro "Registro" e as abas que as outras extensões acrescentam (a do
 * Histórico vem da auditoria e a dos Contatos, do com_prometheus_contatos, onPrometheusAbasDaFicha). O inativo abre só
 * para leitura (decisão 1B): campos travados, o aviso de quem inativou, quando e por quê, e a barra com "Mais ações"
 * (Reativar, para quem pode) e Fechar.
 */
abstract class FichaDoCadastro extends HtmlView
{
    /**
     * Entidade da ficha (tarefas <ficha>.save) e contexto do registro.
     */
    protected const string FICHA    = '';
    protected const string LISTA    = '';
    protected const string CONTEXTO = '';

    /**
     * Chave do aviso do inativo: quando (%1$s), por quem (%2$s) e o motivo (%3$s).
     */
    protected const string AVISO_INATIVO = '';

    /**
     * Rótulo de quando foi inativado, no quadro "Registro" (concorda com o registro: a empresa, o contrato).
     */
    public const string ROTULO_INATIVADO = 'COM_PROMETHEUS_EMPRESAS_INATIVADO_EM';

    /**
     * Chaves dos títulos de registro novo e de edição.
     */
    protected const string TITULO_NOVO   = '';
    protected const string TITULO_EDITAR = '';

    /**
     * @var \Joomla\CMS\Form\Form
     */
    public $form;

    /**
     * @var \stdClass
     */
    public $item;

    /**
     * @var AbaDaFicha[]
     */
    public array $abas = [];

    /**
     * Se o registro só se consulta: o inativo, ou qualquer um para quem não edita (o Leitor).
     */
    public bool $soLeitura = false;

    /**
     * Se o registro está inativo (o aviso de quem inativou e o "Mais ações").
     */
    public bool $inativo = false;

    /**
     * Se a barra tem uma tarefa com motivo (Inativar, Reativar): a tela imprime o diálogo e o cid[] da ficha.
     */
    public bool $comMotivo = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ModeloDaFicha $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form      = $model->getForm();
        $this->item      = $model->getItem();
        $this->inativo   = !empty($this->item->id) && ($this->item->situacao ?? '') === Situacao::Inativo->value;
        $this->soLeitura = $this->inativo || (!empty($this->item->id) && !$this->podeGravar(false));

        if ($this->soLeitura) {
            FichaSoLeitura::travar($this->form);
        }

        $this->abas = $this->abasDasOutrasExtensoes((int) $this->item->id);
        $this->prepararDados();

        $this->addToolbar();
        $this->form->addControlField('task');
        $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

        parent::display($tpl);
    }

    /**
     * Registro novo não tem abas de outras extensões: elas dependem do id.
     *
     * @return  AbaDaFicha[]
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        if ($id === 0) {
            return [];
        }

        $evento = new AbasDaFichaEvent(static::CONTEXTO, $id);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->abas();
    }

    /**
     * O que a subclasse lê além do formulário e do registro.
     */
    protected function prepararDados(): void
    {
    }

    /**
     * Quem pode gravar esta ficha: o mesmo que o controlador confere.
     */
    protected function podeGravar(bool $novo): bool
    {
        return ContentHelper::getActions(EmpresasComponent::OPCAO)->get($novo ? 'core.create' : 'core.edit');
    }

    /**
     * @return  string|null  O nome do usuário; null sem usuário.
     */
    public function nomeDoUsuario(int $id): ?string
    {
        /** @var ModeloDaFicha $model */
        $model = $this->getModel();

        return $model->nomeDoUsuario($id);
    }

    /**
     * O nome do registro, para o título da consulta e do diálogo do motivo.
     */
    abstract public function nomeDoRegistro(): string;

    /**
     * @return  array<string, string>  Tarefa com motivo => ação da ACL, as mesmas que o controlador da lista confere.
     */
    protected function acoesComMotivo(): array
    {
        return PermissaoComMotivo::ACOES;
    }

    /**
     * O aviso do inativo, já traduzido e escapado: a inativação é a última alteração gravada (o inativo não se edita).
     */
    public function avisoDoInativo(): string
    {
        return Text::sprintf(
            static::AVISO_INATIVO,
            HTMLHelper::_('date', $this->item->modified, Text::_('DATE_FORMAT_LC4')),
            $this->escape($this->nomeDoUsuario((int) $this->item->modified_by) ?? Text::_('JUNDEFINED')),
            $this->escape((string) $this->item->motivo_inativacao)
        );
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $novo      = empty($this->item->id);
        $toolbar   = $documento->getToolbar();

        if ($this->soLeitura) {
            $this->barraDaConsulta($toolbar);

            return;
        }

        ToolbarHelper::title(Text::_($novo ? static::TITULO_NOVO : static::TITULO_EDITAR), 'pencil');

        // Aplicar volta à ficha já gravada, que se abre com core.edit: quem só cria fica com Salvar e fechar.
        if ($this->podeGravar($novo) && $this->podeGravar(false)) {
            $toolbar->apply(static::FICHA . '.apply');
        }

        if ($this->podeGravar($novo)) {
            $toolbar->save(static::FICHA . '.save');
        }

        $this->botoesProprios($toolbar);
        $toolbar->cancel(static::FICHA . '.cancel', $novo ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }

    private function barraDaConsulta(Toolbar $toolbar): void
    {
        ToolbarHelper::title($this->escape($this->nomeDoRegistro()), 'eye');

        $acoes           = $this->inativo ? FichaSoLeitura::doInativo(
            static::LISTA,
            $this->getCurrentUser(),
            EmpresasComponent::OPCAO,
            $this->acoesComMotivo()
        ) : [];
        $this->comMotivo = $acoes !== [];

        FichaSoLeitura::barra($toolbar, $acoes, static::FICHA . '.cancel');
    }

    /**
     * Botões da ficha além dos comuns.
     */
    protected function botoesProprios(Toolbar $toolbar): void
    {
    }
}
