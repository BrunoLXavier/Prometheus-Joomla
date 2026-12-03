<?php

namespace Prometheus\Component\Termos\Administrator\View\Importacao;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as VisaoHtml;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;
use Prometheus\Component\Termos\Administrator\Model\ImportacaoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Página de importar e exportar o dicionário (RF-I18N-005): exportar para virar PR e importar com prévia. Cada quadro
 * só aparece para quem tem a ação dele.
 */
class HtmlView extends VisaoHtml
{
    /**
     * @var \Joomla\CMS\Form\Form
     */
    public $form;

    /**
     * @var array{novos: array<string, string>, sinonimos: array<string, string>, mantidos: int}|null
     */
    public ?array $previa = null;

    public bool $podeImportar = false;

    public bool $podeExportar = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ImportacaoModel $model */
        $model = $this->getModel();
        $canDo = ContentHelper::getActions(TermosComponent::OPCAO);

        $this->form         = $model->getForm();
        $this->previa       = $model->getPrevia();
        $this->podeImportar = (bool) $canDo->get('prometheus.importar');
        $this->podeExportar = (bool) $canDo->get('prometheus.exportar');

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        ToolbarHelper::title(Text::_('COM_PROMETHEUS_TERMOS_IMPORTACAO_TITULO'), 'upload');
        $documento->getToolbar()->linkButton('voltar', 'COM_PROMETHEUS_TERMOS_VOLTAR_AO_DICIONARIO')
            ->url(Route::_('index.php?option=' . TermosComponent::OPCAO . '&view=termos', false))
            ->icon('icon-arrow-left')
            ->buttonClass('btn btn-primary');

        parent::display($tpl);
    }
}
