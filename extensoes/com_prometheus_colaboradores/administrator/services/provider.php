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
use Prometheus\Component\Colaboradores\Administrator\Extension\CasosDoComponente;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\ConsultaDosColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\UsoDosValores;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os casos de uso, as leituras e o serviço público dos colaboradores.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Colaboradores'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Colaboradores'));

        $container->share(
            CasosDoComponente::class,
            fn (Container $c) => new CasosDoComponente($c->get(DatabaseInterface::class), new RelogioDoSistema())
        );
        $container->share(
            ConsultaDosColaboradores::class,
            fn (Container $c) => new ConsultaDosColaboradores($c->get(DatabaseInterface::class))
        );
        $container->share(
            UsoDosValores::class,
            fn (Container $c) => new UsoDosValores($c->get(DatabaseInterface::class))
        );

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new ColaboradoresComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
