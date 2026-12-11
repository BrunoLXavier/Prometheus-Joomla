<?php

namespace Prometheus\Component\Termos\Administrator\View\Traducoes;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as VisaoHtml;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Termos\Administrator\Extension\Pendencia;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;
use Prometheus\Component\Termos\Administrator\Model\TraducoesModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Traduções pendentes (RF-I18N-004): por idioma e origem, cada uma com o link de onde se traduz; a barra leva à
 * exportação para quem pode exportar. Sem tradução, a tela cai para o pt-BR (RF-I18N-003).
 */
class HtmlView extends VisaoHtml
{
    /**
     * @var list<Pendencia>
     */
    public $items = [];

    /**
     * @var \Joomla\CMS\Pagination\Pagination
     */
    public $pagination;

    /**
     * @var \Joomla\Registry\Registry
     */
    public $state;

    /**
     * @var \Joomla\CMS\Form\Form|null
     */
    public $filterForm;

    /**
     * @var array<string, mixed>
     */
    public $activeFilters = [];

    /**
     * Idioma => quantas pendências, sem os filtros.
     *
     * @var array<string, int>
     */
    public array $porIdioma = [];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var TraducoesModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->state         = $model->getState();
        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->porIdioma     = $model->porIdioma();

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(TermosComponent::OPCAO);

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_TERMOS_TRADUCOES_TITULO'), 'list');

        if ($canDo->get('prometheus.exportar')) {
            $documento->getToolbar()->linkButton('exportar', 'COM_PROMETHEUS_TERMOS_EXPORTAR')
                ->url(Route::_('index.php?option=' . TermosComponent::OPCAO . '&view=importacao', false))
                ->icon('icon-download')
                ->buttonClass('btn btn-primary');
        }
    }
}
