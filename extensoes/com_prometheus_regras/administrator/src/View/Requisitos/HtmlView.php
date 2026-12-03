<?php

namespace Prometheus\Component\Regras\Administrator\View\Requisitos;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\View\ListaDasRegras;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Requisitos das transições (RF-REG-002, RN-71, RF-TEM-003): Novo, Inativar, Reativar, Excluir definitivamente e
 * "Dispensas concedidas". O requisito de componente desligado aparece com aviso: ele não vale.
 */
class HtmlView extends ListaDasRegras
{
    protected const string TITULO = 'COM_PROMETHEUS_REGRAS_REQUISITOS_TITULO';

    /**
     * Transição => texto, e componente => nome, para as colunas.
     *
     * @var array<int, string>
     */
    public array $transicoes = [];

    /**
     * @var array<string, string>
     */
    public array $componentes = [];

    /**
     * Link do botão "Abrir o workflow"; vazio sem fluxo do Prometheus ou sem permissão de gerenciá-lo.
     */
    private string $linkDoFluxo = '';

    public function display($tpl = null): void
    {
        /** @var \Prometheus\Component\Regras\Administrator\Model\RequisitosModel $model */
        $model             = $this->getModel();
        $origens           = $model->origens();
        $this->transicoes  = $origens->transicoes();
        $this->componentes = $origens->componentes();
        $this->linkDoFluxo = $this->linkDoFluxo($origens->fluxo((int) $model->getState('filter.transicao')));

        parent::display($tpl);
    }

    protected function botoesProprios(Toolbar $toolbar): void
    {
        if (ContentHelper::getActions(RegrasComponent::OPCAO)->get('core.create')) {
            $toolbar->addNew('requisito.add');
        }

        DialogoDeMotivo::botoes($toolbar, RegrasComponent::OPCAO, 'requisitos', $this->situacao);

        $toolbar->linkButton('dispensas', 'COM_PROMETHEUS_REGRAS_DISPENSAS_TITULO')
            ->url(Route::_('index.php?option=' . RegrasComponent::OPCAO . '&view=dispensas', false))
            ->icon('icon-list');

        if ($this->linkDoFluxo !== '') {
            $toolbar->linkButton('fluxo', 'COM_PROMETHEUS_REGRAS_ABRIR_FLUXO')
                ->url($this->linkDoFluxo)
                ->icon('icon-project-diagram');
        }
    }

    /**
     * Com a transição filtrada, as transições do fluxo dela; sem filtro, a lista dos fluxos do contexto. Só para quem
     * gerencia os fluxos do componente dono (core.manage.workflow, a mesma conferência do com_workflow).
     *
     * @param   array{id: int, contexto: string}|null  $fluxo  O fluxo (OrigensDosRequisitos::fluxo).
     */
    private function linkDoFluxo(?array $fluxo): string
    {
        $componente = $fluxo === null ? '' : explode('.', $fluxo['contexto'])[0];

        if ($componente === '' || !$this->getCurrentUser()->authorise('core.manage.workflow', $componente)) {
            return '';
        }

        $link = 'index.php?option=com_workflow&extension=' . rawurlencode($fluxo['contexto']);
        $link .= $this->getModel()->getState('filter.transicao')
            ? '&view=transitions&workflow_id=' . $fluxo['id']
            : '&view=workflows';

        return Route::_($link, false);
    }
}
