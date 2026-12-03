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
use Prometheus\Component\Termos\Administrator\Aplicacao\ConferirTermo;
use Prometheus\Component\Termos\Administrator\Aplicacao\CriacaoDoArquivo;
use Prometheus\Component\Termos\Administrator\Aplicacao\GravarSinonimos;
use Prometheus\Component\Termos\Administrator\Aplicacao\ImportarDicionario;
use Prometheus\Component\Termos\Administrator\Aplicacao\SemearDicionario;
use Prometheus\Component\Termos\Administrator\Aplicacao\TermosAfetados;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;
use Prometheus\Component\Termos\Administrator\Infraestrutura\ArquivosDeIdioma;
use Prometheus\Component\Termos\Administrator\Infraestrutura\DicionarioJoomla;
use Prometheus\Component\Termos\Administrator\Infraestrutura\Exportacao;
use Prometheus\Component\Termos\Administrator\Infraestrutura\PendenciasDeTraducao;
use Prometheus\Component\Termos\Administrator\Infraestrutura\VerificadorDeDependenciasDoTermo;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, o dicionário, os casos de uso dos termos e os comuns (inativar, reativar e
     * excluir definitivamente).
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Termos'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Termos'));

        $container->share(
            DicionarioJoomla::class,
            fn (Container $c) => new DicionarioJoomla($c->get(DatabaseInterface::class))
        );
        $container->share(ArquivosDeIdioma::class, fn () => new ArquivosDeIdioma());

        $this->registrarCasosDosTermos($container);
        $this->registrarCasosComuns($container);

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new TermosComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }

    /**
     * Conferir e gravar o termo, avisar os afetados, importar, exportar e listar as pendências.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    private function registrarCasosDosTermos(Container $container): void
    {
        $dicionario = fn (Container $c) => $c->get(DicionarioJoomla::class);

        $container->share(ConferirTermo::class, fn (Container $c) => new ConferirTermo($dicionario($c)));
        $container->share(TermosAfetados::class, fn (Container $c) => new TermosAfetados($dicionario($c)));
        $container->share(
            ImportarDicionario::class,
            fn (Container $c) => new ImportarDicionario($dicionario($c), $this->portas($c))
        );
        $container->share(
            SemearDicionario::class,
            fn (Container $c) => new SemearDicionario(
                $dicionario($c),
                new CriacaoDoArquivo($dicionario($c), $this->portas($c)),
                new TransacaoJoomla($c->get(DatabaseInterface::class))
            )
        );
        $container->share(
            GravarSinonimos::class,
            fn (Container $c) => new GravarSinonimos(
                $dicionario($c),
                new AuditoriaJoomla($c->get(DatabaseInterface::class), new RelogioDoSistema()),
                new TransacaoJoomla($c->get(DatabaseInterface::class)),
                TermosComponent::CONTEXTO_TERMO
            )
        );
        $container->share(
            Exportacao::class,
            fn (Container $c) => new Exportacao($dicionario($c), $c->get(ArquivosDeIdioma::class))
        );
        $container->share(
            PendenciasDeTraducao::class,
            fn (Container $c) => new PendenciasDeTraducao(
                $dicionario($c),
                $c->get(ArquivosDeIdioma::class),
                $c->get(DatabaseInterface::class)
            )
        );
    }

    /**
     * Inativar, reativar e excluir definitivamente o termo, com os adaptadores da biblioteca.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    private function registrarCasosComuns(Container $container): void
    {
        $repositorio = fn (Container $c) => new RepositorioInativavelJoomla(
            $c->get(DatabaseInterface::class),
            DicionarioJoomla::TERMOS
        );

        $container->share(Inativar::class, fn (Container $c) => new Inativar($repositorio($c), $this->portas($c)));
        $container->share(Reativar::class, fn (Container $c) => new Reativar($repositorio($c), $this->portas($c)));
        $container->share(
            ExcluirDefinitivamente::class,
            fn (Container $c) => new ExcluirDefinitivamente(
                $repositorio($c),
                new VerificadorDeDependenciasDoTermo(),
                $this->portas($c)
            )
        );
    }

    /**
     * Bloqueio, auditoria, transação e contexto do termo, para os casos de uso que escrevem.
     *
     * @param   Container  $c  Contêiner do componente.
     *
     * @return  PortasComuns
     */
    private function portas(Container $c): PortasComuns
    {
        $db = $c->get(DatabaseInterface::class);

        return new PortasComuns(
            new BloqueioJoomla($db, TermosComponent::TABELAS),
            new AuditoriaJoomla($db, new RelogioDoSistema()),
            new TransacaoJoomla($db),
            TermosComponent::CONTEXTO_TERMO
        );
    }
};
