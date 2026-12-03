<?php

namespace Prometheus\Component\Poc\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tarefas da lista (desbloqueio). O AdminController confere o token; o modelo, a permissão.
 */
class ItensController extends AdminController
{
    /**
     * Ver PocComponent::OPCAO.
     *
     * @var string
     */
    protected $option = PocComponent::OPCAO;

    /**
     * O inflector do Joomla é inglês: o plural de "item" não sai "itens" sozinho.
     *
     * @var string
     */
    protected $view_list = 'itens';

    /**
     * @param   string  $name    Modelo.
     * @param   string  $prefix  Prefixo.
     * @param   array   $config  Configuração.
     *
     * @return  BaseDatabaseModel
     */
    public function getModel($name = 'Item', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
