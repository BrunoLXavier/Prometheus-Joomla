<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Prospeccoes;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Model\ProspeccoesModel;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista Prospecções (RF-PRO-001, RN-04): busca, filtros, colunas que ordenam e o seletor de colunas, em cartões no
 * celular. A prospecção nasce no Registrar demanda; a lista só abre a ficha.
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
        /** @var ProspeccoesModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);
        $this->items         = array_map([$this, 'comRotulos'], $model->getItems());
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->addToolbar();

        parent::display($tpl);
    }

    private function comRotulos(\stdClass $item): \stdClass
    {
        $item->empresa     = Rotulos::nomeDaEmpresa((int) $item->empresa_id);
        $item->lider       = Rotulos::colaborador((int) $item->lider_id);
        $item->rotuloArea  = Rotulos::valor('area', (string) $item->area);
        $item->rotuloTemp  = Rotulos::valor('temperatura', (string) $item->temperatura);
        $item->rotuloStatus = Rotulos::status((string) $item->status);

        return $item;
    }

    private function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(ProspeccoesComponent::OPCAO);

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_PROSPECCOES_TITULO'), 'compass');

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $documento->getToolbar()->preferences(ProspeccoesComponent::OPCAO);
        }
    }
}
