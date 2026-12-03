<?php

namespace Prometheus\Component\Poc\Administrator\View\Itens;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;
use Prometheus\Component\Poc\Administrator\Model\ItensModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista de itens.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var list<\stdClass>
     */
    protected $items = [];

    /**
     * @var \Joomla\CMS\Pagination\Pagination
     */
    protected $pagination;

    /**
     * Filtro da situação (ativos ou inativos).
     *
     * @var \Joomla\CMS\Form\Form|null
     */
    public $filterForm;

    /**
     * Situação filtrada: decide entre Inativar e Reativar na barra.
     */
    protected Situacao $situacao = Situacao::Ativo;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ItensModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items      = $model->getItems();
        $this->pagination = $model->getPagination();
        $this->filterForm = $model->getFilterForm();
        $this->situacao   = Situacao::tryFrom((string) $model->getState('filter.situacao')) ?? Situacao::Ativo;

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Cada botão segue a mesma permissão que o controlador confere.
     *
     * @return  void
     */
    protected function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(PocComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_POC_ITENS_TITULO'), 'list');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('item.add');
        }

        DialogoDeMotivo::botoes($toolbar, PocComponent::OPCAO, 'itens', $this->situacao);

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(PocComponent::OPCAO);
        }
    }
}
