<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe as listas e as fichas. O despachante já exige core.manage (consultar empresas, todos os
 * perfis internos); a ficha só abre pela tarefa <ficha>.edit ou <ficha>.add, que conferem a permissão e fazem o
 * check-out.
 */
class DisplayController extends BaseController
{
    /**
     * Ver EmpresasComponent::OPCAO.
     *
     * @var string
     */
    protected $option = EmpresasComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'empresas';

    /**
     * Ficha => lista.
     */
    private const FICHAS = ['empresa' => 'empresas', 'contrato' => 'contratos'];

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
