<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\NaoEncontrado;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: a lista, a ficha (só leitura, sem check-out: a régua, o cabeçalho e o quadro), a consulta dos
 * dados (também pela visão leitura) e a edição de uma seção, que só abre pela tarefa prospeccao.edit (confere core.edit
 * e faz o check-out). O despachante já exige core.manage.
 */
class DisplayController extends BaseController
{
    /**
     * Ver ProspeccoesComponent::OPCAO.
     *
     * @var string
     */
    protected $option = ProspeccoesComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'prospeccoes';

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

        // A consulta pela referência de outro registro (Referencia::link, visão leitura) é a janela dos dados; outra
        // ficha não se consulta aqui, e a resposta é a mesma para o id que não existe e o que existe em outro lugar.
        if ($view === 'leitura') {
            if ($this->input->getCmd('ficha', '') !== 'prospeccao') {
                throw NaoEncontrado::excecao();
            }

            $view = 'ficha';
            $this->input->set('layout', 'dados');
        }

        $this->input->set('view', $view);

        if ($view === 'prospeccao' && !$this->checkEditId($this->option . '.edit.prospeccao', $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=ficha&id=' . $id, false));

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
