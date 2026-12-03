<?php

namespace Prometheus\Component\Poc\Administrator\View\Item;

use Joomla\CMS\Factory;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;
use Prometheus\Component\Poc\Administrator\Model\ItemModel;
use Prometheus\Plugin\System\Ficha\Evento\AbaDaFicha;
use Prometheus\Plugin\System\Ficha\Evento\AbasDaFichaEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do item.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var \Joomla\CMS\Form\Form
     */
    protected $form;

    /**
     * @var \stdClass
     */
    protected $item;

    /**
     * Abas que as outras extensões acrescentam à ficha (onPrometheusAbasDaFicha).
     *
     * @var AbaDaFicha[]
     */
    protected array $abas = [];

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var ItemModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form = $model->getForm();
        $this->item = $model->getItem();
        $this->abas = $this->abasDasOutrasExtensoes((int) $this->item->id);

        // O campo de transição do núcleo usa textos do com_content (grupo "Executar transição").
        Factory::getApplication()->getLanguage()->load('com_content', JPATH_ADMINISTRATOR);

        $this->addToolbar();
        $this->form->addControlField('task');

        parent::display($tpl);
    }

    /**
     * Item novo não tem abas de outras extensões: elas dependem do id.
     *
     * @param   int  $id  Item.
     *
     * @return  AbaDaFicha[]
     */
    private function abasDasOutrasExtensoes(int $id): array
    {
        if ($id === 0) {
            return [];
        }

        $evento = new AbasDaFichaEvent(PocComponent::CONTEXTO_ITEM, $id);
        $this->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->abas();
    }

    /**
     * Cada botão segue a mesma permissão que o controlador confere.
     *
     * @return  void
     */
    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        /** @var HtmlDocument $documento A visão HTML sempre recebe o documento HTML, o único com barra. */
        $documento = $this->getDocument();
        $novo      = empty($this->item->id);
        $canDo     = ContentHelper::getActions(PocComponent::OPCAO);
        $toolbar   = $documento->getToolbar();

        $titulo = $novo ? 'COM_PROMETHEUS_POC_ITEM_NOVO' : 'COM_PROMETHEUS_POC_ITEM_EDITAR';
        ToolbarHelper::title(Text::_($titulo), 'pencil');

        if ($canDo->get($novo ? 'core.create' : 'core.edit')) {
            $toolbar->apply('item.apply');
            $toolbar->save('item.save');
        }

        $toolbar->cancel('item.cancel', $novo ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
