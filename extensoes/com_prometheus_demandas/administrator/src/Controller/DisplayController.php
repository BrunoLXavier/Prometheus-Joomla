<?php

namespace Prometheus\Component\Demandas\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: as versões do questionário (lista e consulta, com prometheus.questionario), o questionário a
 * responder (core.create, a mesma permissão de registrar a demanda) e as fichas da demanda e da versão, que só abrem
 * pelas tarefas demanda.add e versao.edit. Sem visão, vai ao registro de quem pode registrar. O despachante já exige
 * core.manage.
 */
class DisplayController extends BaseController
{
    /**
     * Ver DemandasComponent::OPCAO.
     *
     * @var string
     */
    protected $option = DemandasComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'versoes';

    /** Visão => permissão que ela exige no componente. */
    private const PERMISSOES = [
        'versoes'      => 'prometheus.questionario',
        'versao'       => 'prometheus.questionario',
        'questionario' => 'core.create',
        'demanda'      => 'core.create',
    ];

    /**
     * @param   bool                   $cachable   Pode ir para o cache.
     * @param   array<string, string>  $urlparams  Parâmetros seguros da URL.
     *
     * @return  static|false
     *
     * @throws  \Exception  403 sem a permissão da visão.
     */
    public function display($cachable = false, $urlparams = [])
    {
        // Sem visão (o item do menu Componentes): quem registra demandas vai ao registro; os outros, às versões.
        $registra = $this->app->getIdentity()->authorise('core.create', $this->option);

        if ($this->input->get('view', '') === '' && $registra) {
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&task=demanda.add', false));

            return $this;
        }

        $view   = strtolower((string) $this->input->get('view', $this->default_view));
        $layout = $this->input->getCmd('layout', 'default');
        $id     = $this->input->getInt('id', 0);

        if (!$this->app->getIdentity()->authorise(self::PERMISSOES[$view] ?? 'core.admin', $this->option)) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->input->set('view', $view);

        // A versão publicada ou arquivada se consulta (layout leitura) sem check-out; o rascunho só pela tarefa.
        $edita = ($view === 'versao' && $layout !== 'leitura') || ($view === 'demanda' && $id > 0);

        if ($edita && !$this->checkEditId($this->option . '.edit.' . $view, $id)) {
            $this->setRedirect(
                Route::_('index.php?option=' . $this->option . '&view=versoes', false),
                Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id),
                'error'
            );

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
