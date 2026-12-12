<?php

namespace Prometheus\Component\Delegacao\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: Minhas delegações (o despachante já exige core.manage), Delegar a condução (prometheus.delegar)
 * e Responder (prometheus.responder; a visão confere que quem vê é o designado).
 */
class DisplayController extends BaseController
{
    /**
     * Ver DelegacaoComponent::OPCAO.
     *
     * @var string
     */
    protected $option = DelegacaoComponent::OPCAO;

    /**
     * @var string
     */
    protected $default_view = 'minhas';

    /** Visão => permissão que ela exige no componente. */
    private const PERMISSOES = [
        'minhas'    => 'core.manage',
        'delegar'   => 'prometheus.delegar',
        'responder' => 'prometheus.responder',
    ];

    /**
     * @param   bool                   $cachable   Pode ir para o cache.
     * @param   array<string, string>  $urlparams  Parâmetros seguros da URL.
     *
     * @return  static
     *
     * @throws  \Exception  403 sem a permissão da visão.
     */
    public function display($cachable = false, $urlparams = [])
    {
        $view = strtolower((string) $this->input->get('view', $this->default_view));

        if (!$this->app->getIdentity()->authorise(self::PERMISSOES[$view] ?? 'core.admin', $this->option)) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->input->set('view', $view);

        return parent::display($cachable, $urlparams);
    }
}
