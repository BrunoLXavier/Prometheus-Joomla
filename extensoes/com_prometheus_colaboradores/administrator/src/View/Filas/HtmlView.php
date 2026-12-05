<?php

namespace Prometheus\Component\Colaboradores\Administrator\View\Filas;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\Model\FilasModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Filas por área (RN-37, decisões 3A e 4A): a área escolhida, uma aba para a fila de condução e outra para a de
 * execução, cada uma só para leitura, com "Reordenar" para quem pode (prometheus.fila_reordenar).
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var array<string, \stdClass|null>  Tipo => a fila, com os membros.
     */
    public $items = [];

    /**
     * @var \Joomla\CMS\Form\Form|null
     */
    public $filterForm;

    /**
     * Se quem vê pode reordenar.
     */
    public bool $podeReordenar = false;

    /**
     * Se quem vê pode abrir a ficha do colaborador.
     */
    public bool $podeEditar = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var FilasModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items      = $model->getItems();
        $this->filterForm = $model->getFilterForm();
        $this->filterForm?->setValue('area', 'filter', $model->getState('filter.area'));

        $canDo               = ContentHelper::getActions(ColaboradoresComponent::OPCAO);
        $this->podeReordenar = (bool) $canDo->get(ColaboradoresComponent::ACAO_REORDENAR);
        $this->podeEditar    = (bool) $canDo->get('core.edit');

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(ColaboradoresComponent::OPCAO);

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_COLABORADORES_FILAS_TITULO'), 'list');

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $documento->getToolbar()->preferences(ColaboradoresComponent::OPCAO);
        }
    }
}
