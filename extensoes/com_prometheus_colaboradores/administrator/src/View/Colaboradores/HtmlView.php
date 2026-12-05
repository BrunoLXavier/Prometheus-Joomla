<?php

namespace Prometheus\Component\Colaboradores\Administrator\View\Colaboradores;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\Model\ColaboradoresModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos colaboradores (RF-ORG-003, D-18): itens, paginação, busca e filtros do Atum, e a barra com Novo,
 * Inativar, Reativar, Excluir definitivamente e Opções, cada botão com a mesma permissão que o controlador confere.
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
     * @var array<string, string|null>  Tipo da fila => o limite vigente da carga.
     */
    public array $limites = [];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ColaboradoresModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $componente          = Factory::getApplication()->bootComponent(ColaboradoresComponent::OPCAO);
        $this->limites       = $componente instanceof ColaboradoresComponent ? $componente->limites() : [];

        $this->addToolbar((string) $model->getState('filter.situacao'));

        parent::display($tpl);
    }

    private function addToolbar(string $filtro): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(ColaboradoresComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_COLABORADORES_TITULO'), 'users');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('colaborador.add');
        }

        DialogoDeMotivo::botoes(
            $toolbar,
            'colaboradores',
            $filtro === 'inativo' ? Situacao::Inativo : Situacao::Ativo
        );

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(ColaboradoresComponent::OPCAO);
        }
    }
}
