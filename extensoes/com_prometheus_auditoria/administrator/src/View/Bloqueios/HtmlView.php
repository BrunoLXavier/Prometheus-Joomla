<?php

namespace Prometheus\Component\Auditoria\Administrator\View\Bloqueios;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;
use Prometheus\Component\Auditoria\Administrator\Model\BloqueiosModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Bloqueios ativos (RF-BAS-005, 006): quem edita o quê, desde quando e o último sinal; Encerrar, com motivo, só para
 * quem tem prometheus.encerrar_bloqueio.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var list<\stdClass>
     */
    public array $itens = [];

    /**
     * Estado da lista (a ordem escolhida) e, em $filterForm, o formulário das ferramentas de busca, que só tem a
     * ordem.
     *
     * @var \Joomla\Registry\Registry
     */
    public $state;

    /** @var \Joomla\CMS\Form\Form|null */
    public $filterForm;

    /**
     * @var array<string, mixed>
     */
    public $activeFilters = [];

    /**
     * Minutos sem sinal até o bloqueio se encerrar; null sem as Regras.
     */
    public ?int $expiraMinutos = null;

    /**
     * Se quem vê pode encerrar: a tela mostra as caixas de marcar e o diálogo do motivo.
     */
    public bool $podeEncerrar = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        /** @var BloqueiosModel $model */
        $model = $this->getModel();

        /** @var AuditoriaComponent $auditoria */
        $auditoria = $app->bootComponent(AuditoriaComponent::OPCAO);

        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->itens         = $model->itens($auditoria);
        $this->expiraMinutos = $model->expiraMinutos();
        $this->podeEncerrar  = $app->getIdentity()
            ->authorise('prometheus.encerrar_bloqueio', AuditoriaComponent::OPCAO);

        $agora = Factory::getDate()->toUnix();

        // Minutos até expirar, contados do último sinal de vida (tarefa 1.8); sem sinal ou sem o prazo, sem aviso.
        foreach ($this->itens as $item) {
            $sinal        = $item->ultimo_sinal !== null ? Factory::getDate($item->ultimo_sinal)->toUnix() : null;
            $item->restam = $sinal === null || $this->expiraMinutos === null
                ? null : (int) ceil(($this->expiraMinutos * 60 - ($agora - $sinal)) / 60);
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_AUDITORIA_BLOQUEIOS_TITULO'), 'lock');

        if ($this->podeEncerrar) {
            $toolbar->standardButton('encerrar', 'COM_PROMETHEUS_AUDITORIA_ENCERRAR', 'bloqueios.encerrar')
                ->icon('icon-unlock')
                ->listCheck(true);
        }

        $toolbar->linkButton('atualizar', 'COM_PROMETHEUS_AUDITORIA_ATUALIZAR')
            ->url(Route::_('index.php?option=' . AuditoriaComponent::OPCAO . '&view=bloqueios', false))
            ->icon('icon-refresh');
    }
}
