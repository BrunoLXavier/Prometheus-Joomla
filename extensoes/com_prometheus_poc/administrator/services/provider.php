<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Component\Poc\Administrator\Aplicacao\MudarSituacao;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;
use Prometheus\Component\Poc\Administrator\Infraestrutura\RepositorioDeItensJoomla;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os casos de uso e os adaptadores das portas.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Poc'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Poc'));

        $container->share(
            MudarSituacao::class,
            function (Container $c) {
                $db    = $c->get(DatabaseInterface::class);
                $fluxo = new Workflow(PocComponent::CONTEXTO_ITEM, Factory::getApplication(), $db);

                return new MudarSituacao(new RepositorioDeItensJoomla($db, $fluxo));
            }
        );

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new PocComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
