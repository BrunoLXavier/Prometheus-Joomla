<?php

namespace Prometheus\Component\Auditoria\Administrator\View\Eventos;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;
use Prometheus\Component\Auditoria\Administrator\Model\EventosModel;
use Prometheus\Component\Auditoria\Administrator\Model\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Trilha de auditoria (RD-05, RS-08): só leitura, com os filtros e Exportar; sem botão de excluir nem de expurgar.
 */
class HtmlView extends BaseHtmlView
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
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var EventosModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        // O filtro "Componente" traduz o nome de cada componente pelo .sys.ini dele.
        Rotulos::carregarComponentes($model->componentes());

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(AuditoriaComponent::OPCAO);
        $toolbar   = $documento->getToolbar();
        $exportar  = 'index.php?option=' . AuditoriaComponent::OPCAO . '&task=eventos.exportar&'
            . Session::getFormToken() . '=1';

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_AUDITORIA_EVENTOS_TITULO'), 'list');

        $toolbar->linkButton('exportar', 'COM_PROMETHEUS_AUDITORIA_EXPORTAR')
            ->url(Route::_($exportar, false))
            ->icon('icon-download')
            ->buttonClass('btn btn-primary');

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(AuditoriaComponent::OPCAO);
        }
    }
}
