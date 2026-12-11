<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Prospeccoes\Administrator\Extension\CasosDoComponente;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ConsultaDasProspeccoes;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EmpresasJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\PosseTemporaria;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os adaptadores, os casos de uso e o serviço público das prospecções.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Prospeccoes'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Prospeccoes'));

        // O Workflow do núcleo pede o driver concreto.
        $container->share(DatabaseDriver::class, function (Container $c): DatabaseDriver {
            $db = $c->get(DatabaseInterface::class);

            return $db instanceof DatabaseDriver ? $db : throw new \RuntimeException('banco sem driver');
        });
        $container->share(
            CasosDoComponente::class,
            fn (Container $c) => new CasosDoComponente($c->get(DatabaseDriver::class), new RelogioDoSistema())
        );
        $container->share(
            ConsultaDasProspeccoes::class,
            fn (Container $c) => new ConsultaDasProspeccoes(
                $c->get(DatabaseInterface::class),
                $c->get(CasosDoComponente::class)->repositorio(),
                new EmpresasJoomla()
            )
        );
        $container->share(
            PosseTemporaria::class,
            fn (Container $c) => new PosseTemporaria($c->get(DatabaseInterface::class))
        );

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new ProspeccoesComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
