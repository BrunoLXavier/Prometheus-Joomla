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
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Poc\Administrator\Aplicacao\MudarSituacao;
use Prometheus\Component\Poc\Administrator\Extension\PocComponent;
use Prometheus\Component\Poc\Administrator\Infraestrutura\RepositorioDeItensJoomla;
use Prometheus\Component\Poc\Administrator\Infraestrutura\VerificadorDeDependenciasDoItem;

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

        $this->registrarCasosComuns($container);

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new PocComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }

    /**
     * Inativar, reativar e excluir definitivamente o item, com os adaptadores da biblioteca.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    private function registrarCasosComuns(Container $container): void
    {
        $tabela = '#__prometheus_poc_itens';

        $container->share(
            PortasComuns::class,
            fn (Container $c) => new PortasComuns(
                new BloqueioJoomla($c->get(DatabaseInterface::class), [PocComponent::CONTEXTO_ITEM => $tabela]),
                new AuditoriaJoomla($c->get(DatabaseInterface::class), new RelogioDoSistema()),
                new TransacaoJoomla($c->get(DatabaseInterface::class)),
                PocComponent::CONTEXTO_ITEM
            )
        );
        $container->share(
            RepositorioInativavelJoomla::class,
            fn (Container $c) => new RepositorioInativavelJoomla(
                $c->get(DatabaseInterface::class),
                $tabela,
                PocComponent::CONTEXTO_ITEM
            )
        );
        $container->share(
            Inativar::class,
            fn (Container $c) => new Inativar($c->get(RepositorioInativavelJoomla::class), $c->get(PortasComuns::class))
        );
        $container->share(
            Reativar::class,
            fn (Container $c) => new Reativar($c->get(RepositorioInativavelJoomla::class), $c->get(PortasComuns::class))
        );
        $container->share(
            ExcluirDefinitivamente::class,
            fn (Container $c) => new ExcluirDefinitivamente(
                $c->get(RepositorioInativavelJoomla::class),
                new VerificadorDeDependenciasDoItem(),
                $c->get(PortasComuns::class)
            )
        );
    }
};
