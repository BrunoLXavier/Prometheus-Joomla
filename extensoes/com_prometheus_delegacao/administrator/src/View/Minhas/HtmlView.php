<?php

namespace Prometheus\Component\Delegacao\Administrator\View\Minhas;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;
use Prometheus\Component\Delegacao\Administrator\Model\MinhasModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Minhas delegações (mockup "Minhas delegações"): as abas Aguardando você e Respondidas e, para quem delega, as
 * pendentes, com "Cancelar a delegação" pelo diálogo do motivo.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var list<\stdClass>
     */
    public $items = [];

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
     * @var \Joomla\CMS\Pagination\Pagination
     */
    public $pagination;

    /** @var array<string, int>  Aba => quantas. */
    public array $contagens = [];

    public string $aba = 'aguardando';

    /** Se quem vê delega (e cancela qualquer pendente): a aba das pendentes aparece. */
    public bool $delega = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var MinhasModel $model */
        $model   = $this->getModel();
        $usuario = (int) $this->getCurrentUser()->id;
        $model->setUseExceptions(true);

        $this->state         = $model->getState();
        $this->delega        = $this->getCurrentUser()->authorise('prometheus.delegar', DelegacaoComponent::OPCAO);
        $this->aba           = (string) $this->state->get('aba');
        $this->aba           = $this->aba === 'delegadas' && !$this->delega ? 'aguardando' : $this->aba;
        $this->state->set('aba', $this->aba);
        $this->items         = $model->itens($usuario);
        $this->contagens     = $model->contagens($usuario);
        $this->pagination    = $model->getPagination();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->opcoesDeQuemDelegou($model->quemDelegou($usuario));

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * As contas que delegaram as linhas da aba, como opções do filtro "Delegada por".
     *
     * @param   array<int, string>  $contas  Conta => nome.
     */
    private function opcoesDeQuemDelegou(array $contas): void
    {
        $campo = $this->filterForm?->getXml()->xpath('//field[@name="delegou"]')[0] ?? null;

        foreach ($campo === null ? [] : $contas as $id => $nome) {
            $campo->addChild('option', htmlspecialchars($nome, ENT_XML1))->addAttribute('value', (string) $id);
        }
    }

    private function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $canDo     = ContentHelper::getActions(DelegacaoComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_DELEGACAO_MINHAS_TITULO'), 'users');

        if ($this->aba === 'delegadas' && $this->items !== []) {
            $toolbar->standardButton('cancelar', 'COM_PROMETHEUS_DELEGACAO_CANCELAR', 'delegacao.cancelar')
                ->icon('icon-times')
                ->listCheck(true);
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(DelegacaoComponent::OPCAO);
        }
    }
}
