<?php

namespace Prometheus\Component\Termos\Administrator\View\Termo;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as VisaoHtml;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;
use Prometheus\Component\Termos\Administrator\Model\TermoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do termo (RF-I18N-006): formulário, quadro "Registro" e as abas que as outras extensões acrescentam (a do
 * Histórico vem da auditoria, onPrometheusAbasDaFicha).
 */
class HtmlView extends VisaoHtml
{
    /**
     * @var \Joomla\CMS\Form\Form
     */
    public $form;

    /**
     * @var \stdClass
     */
    public $item;

    /**
     * @var AbaDaFicha[]
     */
    public array $abas = [];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var TermoModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form = $model->getForm();
        $this->item = $model->getItem();
        $this->abas = $this->abasDasOutrasExtensoes((int) $this->item->id);

        $this->addToolbar();
        $this->form->addControlField('task');
        $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

        parent::display($tpl);
    }

    /**
     * @return  AbaDaFicha[]
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        if ($id === 0) {
            return [];
        }

        $evento = new AbasDaFichaEvent(TermosComponent::CONTEXTO_TERMO, $id);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->abas();
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $novo      = empty($this->item->id);
        $canDo     = ContentHelper::getActions(TermosComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        ToolbarHelper::title(
            $novo ? Text::_('COM_PROMETHEUS_TERMOS_TERMO_NOVO')
                : Text::sprintf('COM_PROMETHEUS_TERMOS_TERMO_EDITAR', $this->escape($this->item->termo_pt_br)),
            'pencil'
        );

        // Aplicar volta à ficha já gravada, que se abre com core.edit: quem só cria fica com Salvar e fechar.
        if ($canDo->get($novo ? 'core.create' : 'core.edit') && $canDo->get('core.edit')) {
            $toolbar->apply('termo.apply');
        }

        if ($canDo->get($novo ? 'core.create' : 'core.edit')) {
            $toolbar->save('termo.save');
        }

        $toolbar->cancel('termo.cancel', $novo ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
