<?php

namespace Prometheus\Component\Contatos\Administrator\View\Contatos;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Contatos\Administrator\Model\ContatosModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos contatos (RD-04, RS-20): itens, paginação, busca e filtros do Atum, e a barra com Novo, Inativar, Reativar,
 * Excluir definitivamente, Anonimizar e Opções, cada botão com a mesma permissão que o controlador confere.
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
     * Se a barra tem o Anonimizar: a tela leva a tarefa ao diálogo do motivo.
     */
    public bool $anonimizavel = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ContatosModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        $this->addToolbar((string) $model->getState('filter.situacao'));

        parent::display($tpl);
    }

    private function addToolbar(string $filtro): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(ContatosComponent::OPCAO);
        $toolbar   = $documento->getToolbar();
        $acoes     = ContatosComponent::ACOES_COM_MOTIVO;
        $situacao  = $filtro === 'inativo' ? Situacao::Inativo : Situacao::Ativo;

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_CONTATOS_TITULO'), 'address');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('contato.add');
        }

        DialogoDeMotivo::botoes($toolbar, 'contatos', $situacao, $acoes);

        if (
            $situacao === Situacao::Ativo && PermissaoComMotivo::pode(
                'anonimizar',
                $this->getCurrentUser(),
                ContatosComponent::OPCAO,
                $acoes
            )
        ) {
            $toolbar->standardButton('anonimizar', 'COM_PROMETHEUS_CONTATOS_ANONIMIZAR', 'contatos.anonimizar')
                ->icon('icon-eye-slash')
                ->listCheck(true);
            $this->anonimizavel = true;
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(ContatosComponent::OPCAO);
        }
    }
}
