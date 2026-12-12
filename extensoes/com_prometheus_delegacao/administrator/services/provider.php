<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Delegacao\Administrator\Extension\CasosDoComponente;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante e os casos de uso da delegação.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Delegacao'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Delegacao'));
        $container->share(
            CasosDoComponente::class,
            fn (Container $c) => new CasosDoComponente($c->get(DatabaseInterface::class), new RelogioDoSistema())
        );

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new DelegacaoComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
