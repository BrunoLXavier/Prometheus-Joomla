<?php

namespace Prometheus\Component\Contatos\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: exibe a lista e a ficha. O despachante já exige core.manage (consultar contatos, todos os perfis
 * internos); a ficha só abre pela tarefa contato.edit ou contato.add, que conferem a permissão e fazem o check-out (o
 * anonimizado abre só para leitura, sem check-out).
 */
class DisplayController extends BaseController
{
    /**
     * Ver ContatosComponent::OPCAO.
     *
     * @var string
     */
    protected $option = ContatosComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'contatos';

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

        if ($view === 'contato' && !$this->checkEditId($this->option . '.edit.contato', $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=contatos', false));

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
