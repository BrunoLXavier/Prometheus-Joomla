<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\CasosDeUsoComuns;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Regras\Administrator\Aplicacao\AgendarVigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\CancelarVigencia;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeParametrosJoomla;
use Prometheus\Component\Regras\Administrator\Infraestrutura\RepositorioDeRequisitosJoomla;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente das Regras: parâmetros com vigência (RD-07, RF-REG-001, RF-REG-005) e requisitos das transições
 * (RF-REG-002, RN-71). É o serviço público que os outros alcançam por bootComponent(): RegrasService e a porta
 * RepositorioDeParametros da biblioteca (a moeda base do com_prometheus_configuracao vem por ela), além da semente.
 */
class RegrasComponent extends MVCComponent implements
    BootableExtensionInterface,
    RegrasService,
    RepositorioDeParametros,
    SementeDoComponente,
    CasosDeUsoComuns,
    RegistrosComBloqueio
{
    /**
     * O Joomla deduziria com_regras do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_regras';

    /**
     * Contextos dos registros, para quem não enxerga os eventos da biblioteca (os controladores).
     */
    public const CONTEXTO_PARAMETRO = Contexto::REGRAS_PARAMETRO;
    public const CONTEXTO_REQUISITO = Contexto::REGRAS_REQUISITO;

    /**
     * Contextos => tabela, para o bloqueio de edição. Inativar, reativar e excluir valem só para o requisito: o
     * parâmetro existe porque o código o lê, e o que muda nele é a vigência.
     */
    public const TABELAS = [
        Contexto::REGRAS_PARAMETRO => RepositorioDeParametrosJoomla::PARAMETROS,
        Contexto::REGRAS_REQUISITO => RepositorioDeRequisitosJoomla::REQUISITOS,
    ];

    /**
     * Contêiner filho onde o provider.php registrou os repositórios e os casos de uso.
     */
    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;
    }

    public function tabelasComBloqueio(): array
    {
        return self::TABELAS;
    }

    public function valor(string $codigo): string
    {
        return $this->porCodigo($codigo)->valorEm($this->container->get(Relogio::class)->agora());
    }

    public function requisitos(int $transicaoId): array
    {
        return $this->container->get(RepositorioDeRequisitosJoomla::class)->daTransicao($transicaoId);
    }

    public function dispensados(int $transicaoId, string $contexto, int $registroId): array
    {
        return $this->container->get(RepositorioDeRequisitosJoomla::class)
            ->dispensados($transicaoId, $contexto, $registroId);
    }

    public function porCodigo(string $codigo): Parametro
    {
        return $this->parametros()->porCodigo($codigo);
    }

    public function gravar(Parametro $p): void
    {
        $this->parametros()->gravar($p);
    }

    public function semear(): void
    {
        $this->sementeDosParametros()->semear();
    }

    public function semearParametro(string $codigo, array $semente): void
    {
        $this->sementeDosParametros()->garantir($codigo, $semente);
    }

    public function agendarVigencia(): AgendarVigencia
    {
        return $this->container->get(AgendarVigencia::class);
    }

    public function cancelarVigencia(): CancelarVigencia
    {
        return $this->container->get(CancelarVigencia::class);
    }

    public function inativar(string $contexto): Inativar
    {
        return $this->casoComum(Inativar::class, $contexto);
    }

    public function reativar(string $contexto): Reativar
    {
        return $this->casoComum(Reativar::class, $contexto);
    }

    public function excluirDefinitivamente(string $contexto): ExcluirDefinitivamente
    {
        return $this->casoComum(ExcluirDefinitivamente::class, $contexto);
    }

    /**
     * @template  T of object
     *
     * @param   class-string<T>  $classe    Caso de uso.
     * @param   string           $contexto  Contexto pedido.
     *
     * @return  T
     */
    private function casoComum(string $classe, string $contexto): object
    {
        if ($contexto !== self::CONTEXTO_REQUISITO) {
            throw new \InvalidArgumentException('contexto: ' . $contexto);
        }

        return $this->container->get($classe);
    }

    private function sementeDosParametros(): SementeDosParametros
    {
        return new SementeDosParametros(
            $this->getMVCFactory(),
            $this->parametros(),
            $this->container->get(Relogio::class)
        );
    }

    private function parametros(): RepositorioDeParametrosJoomla
    {
        return $this->container->get(RepositorioDeParametrosJoomla::class);
    }
}
