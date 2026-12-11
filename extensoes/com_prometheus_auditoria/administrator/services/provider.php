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
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\EncerrarBloqueio;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\RegistrarMudanca;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\RegistrarMudancaDeStatus;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;
use Prometheus\Component\Auditoria\Administrator\Infraestrutura\DesbloqueioJoomla;
use Prometheus\Component\Auditoria\Administrator\Infraestrutura\HistoricoDeStatusJoomla;
use Prometheus\Component\Auditoria\Administrator\Infraestrutura\MapaDosBloqueios;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, o mapa das tabelas com check-out e os casos de uso da auditoria e do histórico de
     * status.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Auditoria'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Auditoria'));

        $container->share(
            AuditoriaJoomla::class,
            fn (Container $c) => new AuditoriaJoomla($c->get(DatabaseInterface::class), new RelogioDoSistema())
        );
        $container->share(
            HistoricoDeStatusJoomla::class,
            fn (Container $c) => new HistoricoDeStatusJoomla($c->get(DatabaseInterface::class), new RelogioDoSistema())
        );
        $container->share(MapaDosBloqueios::class, fn () => new MapaDosBloqueios(Factory::getApplication()));
        $container->share(
            RegistrarMudanca::class,
            fn (Container $c) => new RegistrarMudanca($c->get(AuditoriaJoomla::class))
        );
        $container->share(
            RegistrarMudancaDeStatus::class,
            function (Container $c) {
                $db = $c->get(DatabaseInterface::class);

                return new RegistrarMudancaDeStatus(
                    $c->get(HistoricoDeStatusJoomla::class),
                    $c->get(AuditoriaJoomla::class),
                    new TransacaoJoomla($db)
                );
            }
        );
        $container->share(
            EncerrarBloqueio::class,
            function (Container $c) {
                $db   = $c->get(DatabaseInterface::class);
                $mapa = $c->get(MapaDosBloqueios::class);

                return new EncerrarBloqueio(
                    new BloqueioJoomla($db, $mapa->tabelas()),
                    new DesbloqueioJoomla($db, $mapa),
                    $c->get(AuditoriaJoomla::class),
                    new TransacaoJoomla($db)
                );
            }
        );

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new AuditoriaComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
