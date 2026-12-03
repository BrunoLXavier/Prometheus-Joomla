<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe as listas e as fichas. O despachante já exige core.manage, que só o Administrador tem
 * (ACL da Base); as fichas só abrem pela tarefa <ficha>.edit, que faz o check-out.
 */
class DisplayController extends BaseController
{
    /**
     * Ver RegrasComponent::OPCAO.
     *
     * @var string
     */
    protected $option = RegrasComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'parametros';

    /**
     * Ficha => lista.
     */
    private const FICHAS = ['parametro' => 'parametros', 'requisito' => 'requisitos'];

    /**
     * @param   bool                   $cachable   Pode ir para o cache.
     * @param   array<string, string>  $urlparams  Parâmetros seguros da URL.
     *
     * @return  static|false
     */
    public function display($cachable = false, $urlparams = [])
    {
        $view = strtolower((string) $this->input->get('view', $this->default_view));
        $id   = $this->input->getInt('id');
        $this->input->set('view', $view);

        if (isset(self::FICHAS[$view]) && !$this->checkEditId($this->option . '.edit.' . $view, $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . self::FICHAS[$view], false));

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
