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
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Regras\Administrator\Aplicacao\AgendarVigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\ConferenciaDaMoeda;
use Prometheus\Component\Regras\Administrator\Aplicacao\CancelarVigencia;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\Infraestrutura\CadastroDeMoedasJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeParametrosJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeRequisitosJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\VerificadorDeDependenciasDoRequisito;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os repositórios, os casos de uso das vigências e os comuns do requisito.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Regras'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Regras'));

        $container->share(Relogio::class, fn () => new RelogioDoSistema());
        $container->share(
            RepositorioDeParametrosJoomla::class,
            fn (Container $c) => new RepositorioDeParametrosJoomla($c->get(DatabaseInterface::class))
        );
        $container->share(
            RepositorioDeRequisitosJoomla::class,
            fn (Container $c) => new RepositorioDeRequisitosJoomla($c->get(DatabaseInterface::class))
        );

        $this->registrarVigencias($container);
        $this->registrarCasosComuns($container);

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new RegrasComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }

    /**
     * Agendar e cancelar vigência, sobre o parâmetro.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    private function registrarVigencias(Container $container): void
    {
        $container->share(
            AgendarVigencia::class,
            fn (Container $c) => new AgendarVigencia(
                $c->get(RepositorioDeParametrosJoomla::class),
                new ConferenciaDaMoeda($c->get(RepositorioDeParametrosJoomla::class), new CadastroDeMoedasJoomla()),
                $c->get(Relogio::class),
                $this->portas($c, RegrasComponent::CONTEXTO_PARAMETRO)
            )
        );
        $container->share(
            CancelarVigencia::class,
            fn (Container $c) => new CancelarVigencia(
                $c->get(RepositorioDeParametrosJoomla::class),
                $c->get(Relogio::class),
                $this->portas($c, RegrasComponent::CONTEXTO_PARAMETRO)
            )
        );
    }

    /**
     * Inativar, reativar e excluir definitivamente o requisito da transição, com os adaptadores da biblioteca.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    private function registrarCasosComuns(Container $container): void
    {
        $contexto    = RegrasComponent::CONTEXTO_REQUISITO;
        $repositorio = fn (Container $c) => new RepositorioInativavelJoomla(
            $c->get(DatabaseInterface::class),
            RepositorioDeRequisitosJoomla::REQUISITOS
        );

        $container->share(
            Inativar::class,
            fn (Container $c) => new Inativar($repositorio($c), $this->portas($c, $contexto))
        );
        $container->share(
            Reativar::class,
            fn (Container $c) => new Reativar($repositorio($c), $this->portas($c, $contexto))
        );
        $container->share(
            ExcluirDefinitivamente::class,
            fn (Container $c) => new ExcluirDefinitivamente(
                $repositorio($c),
                new VerificadorDeDependenciasDoRequisito($c->get(RepositorioDeRequisitosJoomla::class)),
                $this->portas($c, $contexto)
            )
        );
    }

    /**
     * @param   Container  $c         Contêiner do componente.
     * @param   string     $contexto  Contexto do registro.
     *
     * @return  PortasComuns
     */
    private function portas(Container $c, string $contexto): PortasComuns
    {
        $db = $c->get(DatabaseInterface::class);

        return new PortasComuns(
            new BloqueioJoomla($db, RegrasComponent::TABELAS),
            new AuditoriaJoomla($db, $c->get(Relogio::class)),
            new TransacaoJoomla($db),
            $contexto
        );
    }
};
