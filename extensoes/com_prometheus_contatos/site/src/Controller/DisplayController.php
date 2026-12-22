<?php

namespace Prometheus\Component\Contatos\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Exibe a única visão do site: a página que confirma o pedido de privacidade. O despachante já recusou o resto.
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
    protected $default_view = ContatosComponent::VISAO_DA_CONFIRMACAO;

    /**
     * Nunca vai ao cache: a página leva o token do formulário e o estado da tentativa de quem a abre.
     *
     * @param   bool                   $cachable   Ignorado.
     * @param   array<string, string>  $urlparams  Ignorado.
     *
     * @return  static|false
     */
    public function display($cachable = false, $urlparams = [])
    {
        $this->input->set('view', ContatosComponent::VISAO_DA_CONFIRMACAO);

        return parent::display(false, []);
    }
}
