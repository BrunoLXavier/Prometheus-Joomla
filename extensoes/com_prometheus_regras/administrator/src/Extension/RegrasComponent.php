<?php

namespace Prometheus\Component\Regras\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\RespondeLeituraDoRegistro;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\CasosDeUsoComuns;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Regras\Administrator\Aplicacao\AgendarVigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\CancelarVigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\ConcederDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\EncerrarDispensasDaEtapa;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeDispensa;
use Prometheus\Component\Regras\Administrator\Controller\MensagemDaRegra;
use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Infraestrutura\AcessoAsDispensas;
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
    RegistrosComBloqueio,
    OuveLeituraDoRegistro
{
    use RespondeLeituraDoRegistro;

    protected const FICHAS_COM_HISTORICO = ['parametro' => '', 'requisito' => ''];

    /**
     * O Joomla deduziria com_regras do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_regras';

    /** Contextos dos registros, para quem não enxerga os eventos da biblioteca (os controladores). */
    public const CONTEXTO_PARAMETRO = Contexto::REGRAS_PARAMETRO;
    public const CONTEXTO_REQUISITO = Contexto::REGRAS_REQUISITO;
    public const CONTEXTO_DISPENSA  = Contexto::REGRAS_DISPENSA;

    /**
     * Contextos => tabela, para o bloqueio de edição. Inativar, reativar e excluir valem só para o requisito: o
     * parâmetro existe porque o código o lê, e o que muda nele é a vigência.
     */
    public const TABELAS = [
        Contexto::REGRAS_PARAMETRO => RepositorioDeParametrosJoomla::PARAMETROS,
        Contexto::REGRAS_REQUISITO => RepositorioDeRequisitosJoomla::REQUISITOS,
    ];

    /** Contêiner filho onde o provider.php registrou os repositórios e os casos de uso. */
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

    public function dispensar(int $requisitoId, string $contexto, int $registroId, string $motivo): void
    {
        $pedido = new PedidoDeDispensa(
            $requisitoId,
            new RegistroDispensado($contexto, $registroId),
            $this->quemAge(),
            $motivo
        );

        try {
            $this->container->get(ConcederDispensa::class)->executar($pedido);
        } catch (\DomainException $e) {
            // Quem chama é outro componente: o idioma das Regras pode não estar carregado (cai para o pt-BR).
            $idioma = Factory::getApplication()->getLanguage();
            $pasta  = JPATH_ADMINISTRATOR . '/components/' . self::OPCAO;
            $idioma->load(self::OPCAO, $pasta) || $idioma->load(self::OPCAO, $pasta, 'pt-BR');

            throw new \DomainException(MensagemDaRegra::de($e), 0, $e);
        }
    }

    public function podeDispensar(int $requisitoId): bool
    {
        return $this->container->get(ConcederDispensa::class)->pode($requisitoId, $this->quemAge());
    }

    public function podeVerAsDispensas(): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario !== null && $this->container->get(AcessoAsDispensas::class)->abreALista($usuario, self::OPCAO);
    }

    /**
     * @return  bool  Se a lista Dispensas de quem está conectado se limita às que ele concedeu (entrou só por ter
     *                dispensa ativa).
     */
    public function soAsDispensasDele(): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario !== null && $this->container->get(AcessoAsDispensas::class)->soAsDele($usuario, self::OPCAO);
    }

    /**
     * @return  bool  Se quem está conectado encerra qualquer dispensa (o Administrador); os outros, só as que
     *                concederam.
     */
    public function encerraQualquerDispensa(): bool
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario !== null && $this->container->get(AcessoAsDispensas::class)->encerraQualquer($usuario);
    }

    public function encerrarDaEtapa(string $contexto, int $registroId): void
    {
        $this->container->get(EncerrarDispensasDaEtapa::class)
            ->executar(new RegistroDispensado($contexto, $registroId), $this->quemAge());
    }

    public function encerrarDispensa(): EncerrarDispensa
    {
        return $this->container->get(EncerrarDispensa::class);
    }

    public function porCodigo(string $codigo): Parametro
    {
        return $this->parametros()->porCodigo($codigo);
    }

    public function gravar(Parametro $p): void
    {
        $this->parametros()->gravar($p);
    }

    /**
     * @throws  \RuntimeException  Parâmetro, domínio ou valor que não gravou, ou a Configuração desligada.
     */
    public function semear(): void
    {
        $this->container->get(SementeDosParametros::class)->semear();
        $this->acertarTipo(SementeDosParametros::PTAX_URL, TipoDoParametro::UrlHttps->value);

        $configuracao = Factory::getApplication()->bootComponent('com_prometheus_configuracao');

        if (!$configuracao instanceof ConfiguracaoService) {
            throw new \RuntimeException(self::OPCAO . ': a semente exige a Configuração');
        }

        (new SementeDaDispensa($configuracao))->semear();
    }

    public function acertarTipo(string $codigo, string $tipo): void
    {
        $novo = TipoDoParametro::tryFrom($tipo);

        if ($novo === null || !$this->parametros()->acertarTipo($codigo, $novo)) {
            RenovacaoAnualDasRegras::avisarNoLog('o tipo de ' . $codigo . ' não mudou para ' . $tipo);
        }
    }

    public function semearParametro(string $codigo, array $semente): void
    {
        $this->container->get(SementeDosParametros::class)->garantir($codigo, $semente);
    }

    public function semearRequisito(int $transicaoId, string $codigo, string $componente, int $grupoDispensa): void
    {
        $this->container->get(RepositorioDeRequisitosJoomla::class)
            ->semear($transicaoId, $codigo, $componente, $grupoDispensa);
    }

    public function marcarDispensavelPelaTrilha(int $transicaoId, string $codigo): void
    {
        $this->container->get(RepositorioDeRequisitosJoomla::class)->marcarDispensavelPelaTrilha($transicaoId, $codigo);
    }

    public function tirarGrupoDeDispensa(int $transicaoId, string $codigo, int $grupoSemeado): void
    {
        $ficou = $this->container->get(RepositorioDeRequisitosJoomla::class)
            ->tirarGrupoDeDispensa($transicaoId, $codigo, $grupoSemeado);

        if ($ficou > 0) {
            RenovacaoAnualDasRegras::avisarNoLog('o grupo de dispensa de ' . $codigo . ' (transição ' . $transicaoId
                . ') ficou como o Administrador o deixou: ' . $ficou);
        }
    }

    public function marcarRenovacaoAnual(string $codigo): void
    {
        $this->container->get(RenovacaoAnualDasRegras::class)->marcar($codigo);
    }

    public function encerrarVigenciaDaSemente(string $codigo, string $valor): void
    {
        $this->container->get(RenovacaoAnualDasRegras::class)->encerrarDaSemente($codigo, $valor);
    }

    public function renovarVigenciasAnuais(\DateTimeImmutable $hoje): int
    {
        return $this->container->get(RenovacaoAnualDasRegras::class)->renovar($hoje);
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

    private function quemAge(): int
    {
        return (int) Factory::getApplication()->getIdentity()?->id;
    }

    private function parametros(): RepositorioDeParametrosJoomla
    {
        return $this->container->get(RepositorioDeParametrosJoomla::class);
    }
}
