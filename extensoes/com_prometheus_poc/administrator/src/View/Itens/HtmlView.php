<?php

namespace Prometheus\Component\Poc\Administrator\View\Itens;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista de itens.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var array
     */
    protected $items = [];

    /**
     * @var \Joomla\CMS\Pagination\Pagination
     */
    protected $pagination;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items      = $model->getItems();
        $this->pagination = $model->getPagination();

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Cada botão segue a mesma permissão que o controlador confere.
     *
     * @return  void
     */
    protected function addToolbar(): void
    {
        $canDo   = ContentHelper::getActions(PocComponent::OPCAO);
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_PROMETHEUS_POC_ITENS_TITULO'), 'list');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('item.add');
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences(PocComponent::OPCAO);
        }
    }
}
