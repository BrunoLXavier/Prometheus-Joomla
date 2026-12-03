<?php

namespace Prometheus\Component\Poc\Administrator\View\Item;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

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
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->form = $model->getForm();
        $this->item = $model->getItem();

        // O campo de transição do núcleo usa textos do com_content (grupo "Executar transição").
        Factory::getApplication()->getLanguage()->load('com_content', JPATH_ADMINISTRATOR);

        $this->addToolbar();
        $this->form->addControlField('task');

        parent::display($tpl);
    }

    /**
     * Cada botão segue a mesma permissão que o controlador confere.
     *
     * @return  void
     */
    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $novo    = empty($this->item->id);
        $canDo   = ContentHelper::getActions(PocComponent::OPCAO);
        $toolbar = $this->getDocument()->getToolbar();

        $titulo = $novo ? 'COM_PROMETHEUS_POC_ITEM_NOVO' : 'COM_PROMETHEUS_POC_ITEM_EDITAR';
        ToolbarHelper::title(Text::_($titulo), 'pencil');

        if ($canDo->get($novo ? 'core.create' : 'core.edit')) {
            $toolbar->apply('item.apply');
            $toolbar->save('item.save');
        }

        $toolbar->cancel('item.cancel', $novo ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
