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
use Prometheus\Biblioteca\ExclusaoDefinitiva\RepositorioExcluivel;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Inativacao\RepositorioInativavel;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\MoedaBaseJoomla;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\RepositorioDeDominiosInativaveis;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\RepositorioDeDominiosJoomla;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\RepositorioDeMoedasInativaveis;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\RepositorioDeMoedasJoomla;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\TextosDosCadastros;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\VerificadorDeDependenciasDaCotacao;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\VerificadorDeDependenciasDaMoeda;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\VerificadorDeDependenciasDoDominio;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\VerificadorDeDependenciasDoValor;

return new class () implements ServiceProviderInterface {
    /**
     * Registra o MVC, o despachante, os repositórios e os casos de uso comuns de cada cadastro.
     *
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Configuracao'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Configuracao'));

        $container->share(
            RepositorioDeDominiosJoomla::class,
            fn (Container $c) => new RepositorioDeDominiosJoomla($c->get(DatabaseInterface::class))
        );
        $container->share(
            RepositorioDeMoedasJoomla::class,
            fn (Container $c) => new RepositorioDeMoedasJoomla($c->get(DatabaseInterface::class))
        );
        $container->share(MoedaBaseJoomla::class, fn () => new MoedaBaseJoomla(new RelogioDoSistema()));
        $container->share(
            TextosDosCadastros::class,
            fn (Container $c) => new TextosDosCadastros($c->get(DatabaseInterface::class))
        );

        foreach (array_keys(ConfiguracaoComponent::TABELAS) as $contexto) {
            $this->registrarCasosComuns($container, $contexto);
        }

        $container->set(
            ComponentInterface::class,
            function (Container $c) {
                $component = new ConfiguracaoComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }

    /**
     * Inativar, reativar e excluir definitivamente um cadastro, com os adaptadores da biblioteca.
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
                new BloqueioJoomla($db, ConfiguracaoComponent::TABELAS),
                new AuditoriaJoomla($db, new RelogioDoSistema()),
                new TransacaoJoomla($db),
                $contexto
            );
        };

        $container->share(
            ConfiguracaoComponent::chaveDoCaso(Inativar::class, $contexto),
            fn (Container $c) => new Inativar($this->repositorio($c, $contexto), $portas($c))
        );
        $container->share(
            ConfiguracaoComponent::chaveDoCaso(Reativar::class, $contexto),
            fn (Container $c) => new Reativar($this->repositorio($c, $contexto), $portas($c))
        );
        $container->share(
            ConfiguracaoComponent::chaveDoCaso(ExcluirDefinitivamente::class, $contexto),
            fn (Container $c) => new ExcluirDefinitivamente(
                $this->repositorio($c, $contexto),
                $this->verificador($c, $contexto),
                $portas($c)
            )
        );
    }

    /**
     * A tabela genérica da biblioteca; a das moedas trava a moeda base (RD-15).
     *
     * @param   Container  $c         Contêiner do componente.
     * @param   string     $contexto  Contexto do cadastro.
     *
     * @return  RepositorioInativavel&RepositorioExcluivel
     */
    private function repositorio(Container $c, string $contexto): RepositorioInativavel&RepositorioExcluivel
    {
        $tabela = new RepositorioInativavelJoomla(
            $c->get(DatabaseInterface::class),
            ConfiguracaoComponent::TABELAS[$contexto]
        );

        return match ($contexto) {
            Contexto::CONFIGURACAO_DOMINIO => new RepositorioDeDominiosInativaveis(
                $tabela,
                $c->get(RepositorioDeDominiosJoomla::class)
            ),
            Contexto::CONFIGURACAO_MOEDA   => new RepositorioDeMoedasInativaveis(
                $tabela,
                $c->get(RepositorioDeMoedasJoomla::class),
                $c->get(MoedaBaseJoomla::class)
            ),
            default                        => $tabela,
        };
    }

    /**
     * @param   Container  $c         Contêiner do componente.
     * @param   string     $contexto  Contexto do cadastro.
     *
     * @return  VerificadorDeDependencias
     */
    private function verificador(Container $c, string $contexto): VerificadorDeDependencias
    {
        return match ($contexto) {
            Contexto::CONFIGURACAO_DOMINIO => new VerificadorDeDependenciasDoDominio($c->get(DatabaseInterface::class)),
            Contexto::CONFIGURACAO_VALOR   => new VerificadorDeDependenciasDoValor(
                $c->get(RepositorioDeDominiosJoomla::class)
            ),
            Contexto::CONFIGURACAO_MOEDA   => new VerificadorDeDependenciasDaMoeda(
                $c->get(RepositorioDeMoedasJoomla::class)
            ),
            default                        => new VerificadorDeDependenciasDaCotacao(),
        };
    }
};
