<?php

namespace Prometheus\Component\Delegacao\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controlador padrão: Minhas delegações (o despachante já exige core.manage), Delegar a condução ou a execução
 * (prometheus.delegar) e Responder (prometheus.responder; a visão confere que quem vê é o designado).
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

        if ($view === 'delegar' && !$this->execucaoPermitida()) {
            return $this;
        }

        return parent::display($cachable, $urlparams);
    }

    /**
     * A delegação da execução só abre na Aceita com a passagem completa (RN-30), também pela URL direta: sem ela,
     * volta à ficha com a mensagem da regra.
     */
    private function execucaoPermitida(): bool
    {
        $prospeccao = $this->input->getInt('prospeccao', 0);
        $componente = $this->app->bootComponent($this->option);

        if (
            $this->input->getCmd('tipo', '') !== Delegacao::EXECUCAO
            || !$componente instanceof DelegacaoComponent
            || $componente->casos()->vizinhos()->passagemCompleta($prospeccao)
        ) {
            return true;
        }

        $componente->carregarIdioma();
        $this->setRedirect(
            Route::_('index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . $prospeccao, false),
            Text::_('COM_PROMETHEUS_DELEGACAO_ERRO_PASSAGEM_INCOMPLETA'),
            'error'
        );

        return false;
    }
}
