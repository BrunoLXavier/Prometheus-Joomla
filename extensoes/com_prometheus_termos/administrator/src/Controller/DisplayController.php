<?php

namespace Prometheus\Component\Termos\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe o dicionário, a ficha do termo, as traduções pendentes e a página de importar e exportar.
 * O despachante já exige core.manage, que só o Administrador tem (ACL da Base); a ficha só abre pela tarefa
 * termo.edit, que faz o check-out; a página de importar e exportar exige uma das duas ações.
 */
class DisplayController extends BaseController
{
    /**
     * Ver TermosComponent::OPCAO.
     *
     * @var string
     */
    protected $option = TermosComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'termos';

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

        if ($view === 'termo' && !$this->checkEditId($this->option . '.edit.termo', $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=termos', false));

            return false;
        }

        $usuario = $this->app->getIdentity();

        if (
            $view === 'importacao' && !$usuario->authorise('prometheus.importar', $this->option)
            && !$usuario->authorise('prometheus.exportar', $this->option)
        ) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return parent::display($cachable, $urlparams);
    }
}
