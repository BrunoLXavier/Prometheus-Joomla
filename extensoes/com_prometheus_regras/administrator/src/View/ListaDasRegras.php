<?php

namespace Prometheus\Component\Regras\Administrator\View;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\Model\ListaDasRegras as ModeloDaLista;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das listas das Regras: itens, paginação, busca e filtros do Atum, e a barra com os botões da lista (cada um com
 * a mesma permissão que o controlador confere) e as Opções.
 */
abstract class ListaDasRegras extends HtmlView
{
    /**
     * Chave do título da tela.
     */
    protected const string TITULO = '';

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

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(RegrasComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::_(static::TITULO), 'list');
        $this->botoesProprios($toolbar);

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(RegrasComponent::OPCAO);
        }
    }

    /**
     * Botões da lista além das Opções.
     */
    protected function botoesProprios(Toolbar $toolbar): void
    {
    }
}
