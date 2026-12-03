<?php

namespace Prometheus\Component\Termos\Administrator\View\Termos;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as VisaoHtml;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;
use Prometheus\Component\Termos\Administrator\Model\TermosModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista do dicionário (RF-I18N-006): busca e filtro de situação do Atum e a barra com Novo termo, Inativar, Reativar,
 * Excluir definitivamente, Importar e exportar e Opções, cada botão com a permissão que o controlador confere.
 */
class HtmlView extends VisaoHtml
{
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
        /** @var TermosModel $model */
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
        $canDo     = ContentHelper::getActions(TermosComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_TERMOS_DICIONARIO_TITULO'), 'list');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('termo.add', 'COM_PROMETHEUS_TERMOS_NOVO_TERMO');
        }

        DialogoDeMotivo::botoes($toolbar, TermosComponent::OPCAO, 'termos', $this->situacao);

        if ($canDo->get('prometheus.importar') || $canDo->get('prometheus.exportar')) {
            $toolbar->linkButton('importar', 'COM_PROMETHEUS_TERMOS_IMPORTAR_E_EXPORTAR')
                ->url(Route::_('index.php?option=' . TermosComponent::OPCAO . '&view=importacao', false))
                ->icon('icon-upload');
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(TermosComponent::OPCAO);
        }
    }
}
