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
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Contatos\Administrator\Extension\CasosDoComponente;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Contatos\Administrator\Extension\ServicoDosContatos;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\CadastroDeContatosJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\ConsultaDosContatos;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\PosseTemporaria;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\RepositorioDeContatosJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\UsoDosValores;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\VerificadorDeDependenciasDoContato;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os adaptadores, os casos de uso e o serviço público dos contatos.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Contatos'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Contatos'));

        $container->share(
            CasosDoComponente::class,
            fn (Container $c) => new CasosDoComponente($c->get(DatabaseInterface::class), new RelogioDoSistema())
        );
        $container->share(
            ConsultaDosContatos::class,
            fn (Container $c) => new ConsultaDosContatos($c->get(DatabaseInterface::class))
        );
        $container->share(
            PosseTemporaria::class,
            fn (Container $c) => new PosseTemporaria($c->get(DatabaseInterface::class))
        );
        $container->share(
            UsoDosValores::class,
            fn (Container $c) => new UsoDosValores($c->get(DatabaseInterface::class))
        );
        $container->share(
            ServicoDosContatos::class,
            fn (Container $c) => new ServicoDosContatos(
                $c->get(ConsultaDosContatos::class),
                $c->get(CasosDoComponente::class),
                $c->get(PosseTemporaria::class)
            )
        );

        $this->registrarCasosComuns($container);

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new ContatosComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }

    /**
     * Inativar, reativar e excluir definitivamente, com os adaptadores da biblioteca; o repositório recusa o contato
     * anonimizado. A exclusão pergunta aos outros componentes o que cita o contato.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    private function registrarCasosComuns(Container $container): void
    {
        $portas = function (Container $c): PortasComuns {
            $db = $c->get(DatabaseInterface::class);

            return new PortasComuns(
                new BloqueioJoomla($db, ContatosComponent::TABELAS),
                new AuditoriaJoomla($db, new RelogioDoSistema()),
                new TransacaoJoomla($db),
                ContatosComponent::CONTEXTO
            );
        };
        $tabela = fn (Container $c) => new RepositorioDeContatosJoomla(
            new RepositorioInativavelJoomla($c->get(DatabaseInterface::class), Tabelas::CONTATOS),
            new CadastroDeContatosJoomla($c->get(DatabaseInterface::class))
        );

        $container->share(
            ContatosComponent::chaveDoCaso(Inativar::class),
            fn (Container $c) => new Inativar($tabela($c), $portas($c))
        );
        $container->share(
            ContatosComponent::chaveDoCaso(Reativar::class),
            fn (Container $c) => new Reativar($tabela($c), $portas($c))
        );
        $container->share(
            ContatosComponent::chaveDoCaso(ExcluirDefinitivamente::class),
            fn (Container $c) => new ExcluirDefinitivamente(
                $tabela($c),
                new VerificadorDeDependenciasDoContato(),
                $portas($c)
            )
        );
    }
};
