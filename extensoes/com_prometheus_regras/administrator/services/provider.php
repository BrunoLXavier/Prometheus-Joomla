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
use Prometheus\Component\Regras\Administrator\Aplicacao\ConcederDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensasDaEtapa;
use Prometheus\Component\Regras\Administrator\Aplicacao\PortasDaDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\RenovarVigenciasAnuais;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\Extension\RenovacaoAnualDasRegras;
use Prometheus\Component\Regras\Administrator\Extension\SementeDosParametros;
use Prometheus\Component\Regras\Administrator\Infraestrutura\AcessoAsDispensas;
use Prometheus\Component\Regras\Administrator\Infraestrutura\CadastroDeMoedasJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\PessoasDaDispensaJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeDispensasJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeParametrosJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeRequisitosJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\VerificadorDeDependenciasDoRequisito;
use Prometheus\Component\Regras\Administrator\Infraestrutura\VigenciasAnuaisJoomla;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os repositórios e os casos de uso das vigências, das dispensas e os comuns do
     * requisito.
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

        $container->share(
            SementeDosParametros::class,
            fn (Container $c) => new SementeDosParametros(
                $c->get(MVCFactoryInterface::class),
                $c->get(RepositorioDeParametrosJoomla::class),
                $c->get(Relogio::class)
            )
        );

        $this->registrarVigencias($container);
        $this->registrarDispensas($container);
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
     * Agendar e cancelar vigência, sobre o parâmetro, e a renovação anual (a rotina diária, RN-11).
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
            VigenciasAnuaisJoomla::class,
            fn (Container $c) => new VigenciasAnuaisJoomla(
                $c->get(DatabaseInterface::class),
                $c->get(RepositorioDeParametrosJoomla::class)
            )
        );
        $container->share(
            RenovacaoAnualDasRegras::class,
            fn (Container $c) => new RenovacaoAnualDasRegras(
                $c->get(VigenciasAnuaisJoomla::class),
                $c->get(RepositorioDeParametrosJoomla::class),
                new RenovarVigenciasAnuais(
                    $c->get(VigenciasAnuaisJoomla::class),
                    $this->portas($c, RegrasComponent::CONTEXTO_PARAMETRO)
                ),
                $c->get(Relogio::class)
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
     * Conceder e encerrar dispensas (decisão 5B), sem bloqueio de edição: a dispensa não tem ficha, e a concessão vem
     * da ficha do registro, que já tem o bloqueio dela.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    private function registrarDispensas(Container $container): void
    {
        $repositorio = fn (Container $c) => new RepositorioDeDispensasJoomla($c->get(DatabaseInterface::class));
        $portas      = fn (Container $c) => new PortasDaDispensa(
            new AuditoriaJoomla($c->get(DatabaseInterface::class), $c->get(Relogio::class)),
            new TransacaoJoomla($c->get(DatabaseInterface::class)),
            $c->get(Relogio::class),
            RegrasComponent::CONTEXTO_DISPENSA
        );

        $container->share(PessoasDaDispensaJoomla::class, fn () => new PessoasDaDispensaJoomla());
        $container->share(
            ConcederDispensa::class,
            fn (Container $c) => new ConcederDispensa(
                $repositorio($c),
                $c->get(PessoasDaDispensaJoomla::class),
                $portas($c)
            )
        );
        $container->share(
            EncerrarDispensa::class,
            fn (Container $c) => new EncerrarDispensa(
                $repositorio($c),
                $c->get(PessoasDaDispensaJoomla::class),
                $portas($c)
            )
        );
        $container->share(
            AcessoAsDispensas::class,
            fn (Container $c) => new AcessoAsDispensas(
                $c->get(DatabaseInterface::class),
                $c->get(PessoasDaDispensaJoomla::class)
            )
        );
        $container->share(
            EncerrarDispensasDaEtapa::class,
            fn (Container $c) => new EncerrarDispensasDaEtapa($repositorio($c), $portas($c))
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
