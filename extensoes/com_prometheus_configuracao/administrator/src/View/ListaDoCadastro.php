<?php

namespace Prometheus\Component\Configuracao\Administrator\View;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Configuracao\Administrator\Model\ListaDoCadastro as ModeloDaLista;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das listas dos cadastros: itens, paginação, busca e filtros do Atum, e a barra com Novo, Inativar, Reativar,
 * Excluir definitivamente e Opções, cada botão com a mesma permissão que o controlador confere.
 */
abstract class ListaDoCadastro extends HtmlView
{
    /**
     * Chave do título da tela.
     */
    protected const string TITULO = '';

    /**
     * Lista e ficha nas tarefas (<lista>.inativar, <ficha>.add).
     */
    protected const string LISTA = '';
    protected const string FICHA = '';

    /**
     * @var list<\stdClass>
     */
    public $items = [];

    /**
     * @var \Joomla\CMS\Pagination\Pagination
     */
    public $pagination;

    /**
     * @var \Joomla\CMS\Form\Form|null
     */
    public $filterForm;

    /**
     * @var array<string, mixed>
     */
    public $activeFilters = [];

    /**
     * @var \Joomla\CMS\MVC\Model\State
     */
    public $state;

    /**
     * Situação filtrada: decide entre Inativar e Reativar na barra.
     */
    public Situacao $situacao = Situacao::Ativo;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ModeloDaLista $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->situacao      = Situacao::tryFrom((string) $model->getState('filter.situacao')) ?? Situacao::Ativo;

        $this->prepararDados();
        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * O que a subclasse lê do modelo além da lista.
     */
    protected function prepararDados(): void
    {
    }

    /**
     * @return  string  Título da tela, já traduzido.
     */
    protected function titulo(): string
    {
        return Text::_(static::TITULO);
    }

    /**
     * Quem pode criar um registro desta lista.
     */
    protected function podeCriar(): bool
    {
        return ContentHelper::getActions(ConfiguracaoComponent::OPCAO)->get('core.create');
    }

    protected function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(ConfiguracaoComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title($this->titulo(), 'list');

        if ($this->podeCriar()) {
            $toolbar->addNew(static::FICHA . '.add');
        }

        DialogoDeMotivo::botoes($toolbar, ConfiguracaoComponent::OPCAO, static::LISTA, $this->situacao);
        $this->botoesProprios($toolbar);

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(ConfiguracaoComponent::OPCAO);
        }
    }

    /**
     * @return  string  Código da moeda base, ou vazio enquanto o parâmetro moeda_base não existe.
     */
    protected function codigoDaMoedaBase(): string
    {
        /** @var ConfiguracaoComponent $componente */
        $componente = Factory::getApplication()->bootComponent(ConfiguracaoComponent::OPCAO);

        try {
            return $componente->moedaBase()->codigoIso;
        } catch (\DomainException) {
            return '';
        }
    }

    /**
     * Botões da lista além dos comuns.
     */
    protected function botoesProprios(Toolbar $toolbar): void
    {
    }
}
