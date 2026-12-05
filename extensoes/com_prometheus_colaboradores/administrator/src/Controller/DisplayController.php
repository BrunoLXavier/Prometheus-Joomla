<?php

namespace Prometheus\Component\Colaboradores\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe as listas (Colaboradores e Filas por área) e as fichas. O despachante já exige
 * core.manage (consultar colaboradores, todos os perfis internos); a ficha do colaborador e a fila em reordenação só
 * abrem pelas tarefas colaborador.edit, colaborador.add e fila.edit, que conferem a permissão e pegam o check-out.
 */
class DisplayController extends BaseController
{
    /** Ficha => a lista para onde volta quem chega sem a tarefa. */
    private const FICHAS = ['colaborador' => 'colaboradores', 'fila' => 'filas'];

    /**
     * Ver ColaboradoresComponent::OPCAO.
     *
     * @var string
     */
    protected $option = ColaboradoresComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'colaboradores';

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

        $lista = self::FICHAS[$view] ?? null;

        if ($lista !== null && !$this->checkEditId($this->option . '.edit.' . $view, $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $lista, false));

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
