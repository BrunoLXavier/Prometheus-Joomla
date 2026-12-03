<?php

namespace Prometheus\Component\Poc\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe a lista ou a ficha.
 */
class DisplayController extends BaseController
{
    /**
     * Ver PocComponent::OPCAO.
     *
     * @var string
     */
    protected $option = PocComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'itens';

    /**
     * @param   bool                   $cachable   Pode ir para o cache.
     * @param   array<string, string>  $urlparams  Parâmetros seguros da URL.
     *
     * @return  static|false
     */
    public function display($cachable = false, $urlparams = [])
    {
        $view   = $this->input->get('view', $this->default_view);
        $layout = $this->input->get('layout', 'default');
        $id     = $this->input->getInt('id');

        // A ficha só abre pela tarefa item.edit, que faz o check-out.
        if ($view === 'item' && $layout === 'edit' && !$this->checkEditId($this->option . '.edit.item', $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=itens', false));

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
