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
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Empresas\Administrator\Extension\CasosDoComponente;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\ConsultaDasEmpresas;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\DivisoesDaCnae;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\SemDependencias;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\UsoDosValores;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\VerificadorDeDependenciasDaEmpresa;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os adaptadores e os casos de uso das empresas e dos contratos anteriores.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Empresas'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Empresas'));

        $container->share(
            CasosDoComponente::class,
            fn (Container $c) => new CasosDoComponente($c->get(DatabaseInterface::class), new RelogioDoSistema())
        );
        $container->share(
            ConsultaDasEmpresas::class,
            fn (Container $c) => new ConsultaDasEmpresas($c->get(DatabaseInterface::class))
        );
        $container->share(
            DivisoesDaCnae::class,
            fn (Container $c) => new DivisoesDaCnae($c->get(DatabaseInterface::class))
        );
        $container->share(
            UsoDosValores::class,
            fn (Container $c) => new UsoDosValores($c->get(DatabaseInterface::class))
        );

        foreach (array_keys(EmpresasComponent::TABELAS) as $contexto) {
            $this->registrarCasosComuns($container, $contexto);
        }

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new EmpresasComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }

    /**
     * Inativar, reativar e excluir definitivamente, com os adaptadores da biblioteca. A empresa pergunta aos outros
     * componentes o que a cita; nada cita o contrato anterior.
     *
     * @param   Container  $container  Contêiner do componente.
     * @param   string     $contexto   Contexto do cadastro.
     *
     * @return  void
     */
    private function registrarCasosComuns(Container $container, string $contexto): void
    {
        $portas = function (Container $c) use ($contexto): PortasComuns {
            $db = $c->get(DatabaseInterface::class);

            return new PortasComuns(
                new BloqueioJoomla($db, EmpresasComponent::TABELAS),
                new AuditoriaJoomla($db, new RelogioDoSistema()),
                new TransacaoJoomla($db),
                $contexto
            );
        };
        $tabela = fn (Container $c) => new RepositorioInativavelJoomla(
            $c->get(DatabaseInterface::class),
            EmpresasComponent::TABELAS[$contexto]
        );

        $container->share(
            EmpresasComponent::chaveDoCaso(Inativar::class, $contexto),
            fn (Container $c) => new Inativar($tabela($c), $portas($c))
        );
        $container->share(
            EmpresasComponent::chaveDoCaso(Reativar::class, $contexto),
            fn (Container $c) => new Reativar($tabela($c), $portas($c))
        );
        $container->share(
            EmpresasComponent::chaveDoCaso(ExcluirDefinitivamente::class, $contexto),
            fn (Container $c) => new ExcluirDefinitivamente(
                $tabela($c),
                $contexto === Contexto::EMPRESAS_EMPRESA
                    ? new VerificadorDeDependenciasDaEmpresa($c->get(DatabaseInterface::class))
                    : new SemDependencias(),
                $portas($c)
            )
        );
    }
};
