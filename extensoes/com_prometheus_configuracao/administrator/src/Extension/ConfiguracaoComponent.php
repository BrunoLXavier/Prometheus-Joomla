<?php

namespace Prometheus\Component\Configuracao\Administrator\Extension;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Dominio\ValorDeDominio;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\RespondeLeituraDoRegistro;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Instalacao\OpcoesDoComponente;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\CasosDeUsoComuns;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Biblioteca\Joomla\Mvc\PerfilAdministrador;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Biblioteca\Valor\ParDeMoedas;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\MoedaBaseJoomla;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\RepositorioDeDominiosJoomla;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\RepositorioDeMoedasJoomla;
use Prometheus\Component\Configuracao\Administrator\Infraestrutura\TextosDosCadastros;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente da Configuração: domínios, moedas e cotações (RD-15 a RD-17, RD-19). É o serviço público que os outros
 * componentes e a biblioteca alcançam por bootComponent(): ConfiguracaoService (e com ela os campos DominioField e
 * DinheiroField), os perfis das Opções (RF-ADM-006) e a semente das moedas.
 */
class ConfiguracaoComponent extends MVCComponent implements
    BootableExtensionInterface,
    ConfiguracaoService,
    PerfilAdministrador,
    SementeDoComponente,
    CasosDeUsoComuns,
    RegistrosComBloqueio,
    OuveLeituraDoRegistro
{
    use RespondeLeituraDoRegistro;

    protected const FICHAS_COM_HISTORICO = [
        'dominio' => 'core.create', 'valor' => 'core.create', 'moeda' => 'core.create', 'cotacao' => '',
    ];

    /**
     * O Joomla deduziria com_configuracao do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_configuracao';

    /**
     * Contextos dos cadastros, para quem não enxerga os eventos da biblioteca (os controladores).
     */
    public const CONTEXTO_DOMINIO = Contexto::CONFIGURACAO_DOMINIO;
    public const CONTEXTO_VALOR   = Contexto::CONFIGURACAO_VALOR;
    public const CONTEXTO_MOEDA   = Contexto::CONFIGURACAO_MOEDA;
    public const CONTEXTO_COTACAO = Contexto::CONFIGURACAO_COTACAO;

    /**
     * Contextos dos cadastros => tabela.
     */
    public const TABELAS = [
        Contexto::CONFIGURACAO_DOMINIO => RepositorioDeDominiosJoomla::DOMINIOS,
        Contexto::CONFIGURACAO_VALOR   => RepositorioDeDominiosJoomla::VALORES,
        Contexto::CONFIGURACAO_MOEDA   => RepositorioDeMoedasJoomla::MOEDAS,
        Contexto::CONFIGURACAO_COTACAO => RepositorioDeMoedasJoomla::COTACOES,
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

    public function valoresAtivos(string $dominio): array
    {
        return $this->dominios()->valoresAtivos($dominio);
    }

    public function valor(string $dominio, string $codigo): ValorDeDominio
    {
        return $this->dominios()->valor($dominio, $codigo);
    }

    public function rotulo(string $dominio, string $codigo, string $idioma = ''): string
    {
        return $this->dominios()->rotulo($dominio, $codigo, $idioma);
    }

    public function ordemDosRotulos(string $dominio, string $idioma = ''): array
    {
        return $this->dominios()->ordemDosRotulos($dominio, $idioma);
    }

    public function buscarValores(string $dominio, string $texto, int $limite): array
    {
        return $this->dominios()->buscarValores($dominio, $texto, $limite);
    }

    public function moedasAtivas(): array
    {
        return $this->moedas()->moedasAtivas();
    }

    public function moeda(string $codigo): Moeda
    {
        return $this->moedas()->moeda($codigo);
    }

    /**
     * @throws  \DomainException  Sem o parâmetro moeda_base vigente (com_prometheus_regras) ou com moeda fora do
     *                            cadastro.
     */
    public function moedaBase(): Moeda
    {
        $codigo = $this->container->get(MoedaBaseJoomla::class)->codigo();

        return $this->moedas()->moeda($codigo ?? throw new \DomainException(MoedaBaseJoomla::PARAMETRO));
    }

    public function cotacao(Moeda $moeda, \DateTimeImmutable $data): ?Cotacao
    {
        $base = $this->moedaBase();

        return $moeda->igual($base) ? null : $this->moedas()->cotacao(new ParDeMoedas($moeda, $base), $data);
    }

    public function haCotacaoSalva(): bool
    {
        return $this->moedas()->haCotacao();
    }

    public function textosNosIdiomas(): array
    {
        return $this->container->get(TextosDosCadastros::class)->todos();
    }

    public function gruposDosPerfis(): array
    {
        $campos = ['administrador' => 'grupo_administrador', 'coordenacao' => 'grupo_coordenacao',
            'empresa' => 'grupo_empresa'];

        // Na instalação do pacote, a lista do ComponentHelper é de antes da Configuração: as Opções vêm do banco.
        if (!ComponentHelper::isInstalled(self::OPCAO)) {
            $gravadas = new OpcoesDoComponente($this->container->get(DatabaseInterface::class));

            return array_map(fn (string $campo): int => (int) $gravadas->valor(self::OPCAO, $campo), $campos);
        }

        $opcoes = ComponentHelper::getParams(self::OPCAO);

        return array_map(fn (string $campo): int => (int) $opcoes->get($campo, 0), $campos);
    }

    /**
     * Quem está no grupo escolhido como Administrador nas Opções ou num grupo abaixo dele (RF-ADM-006). Sem grupo
     * escolhido, ninguém é.
     */
    public function ehAdministrador(int $usuarioId): bool
    {
        $grupo = $this->gruposDosPerfis()['administrador'];

        return $grupo > 0 && $usuarioId > 0
            && \in_array($grupo, array_map('intval', Access::getGroupsByUser($usuarioId)), true);
    }

    public function semear(): void
    {
        $semeadas = new CodigosSemeadosJoomla(
            $this->container->get(DatabaseInterface::class),
            SementeDasMoedas::SEMEADAS
        );
        (new SementeDasMoedas($this->getMVCFactory(), $semeadas))->semear();
    }

    public function semearDominio(ItemDaSemente $dominio, string $usadoEm): void
    {
        (new SementeDeDominios($this->getMVCFactory()))->dominio($dominio, $usadoEm);
    }

    public function semearValores(string $dominio, array $valores): void
    {
        (new SementeDeDominios($this->getMVCFactory()))->valores($dominio, $valores);
    }

    public function protegerValor(string $dominio, string $codigo): void
    {
        (new SementeDeDominios($this->getMVCFactory()))->proteger($dominio, $codigo);
    }

    public function criarValor(string $dominio, ItemDaSemente $valor): void
    {
        (new SementeDeDominios($this->getMVCFactory()))->valorCriado($dominio, $valor);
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
     * Chave do caso de uso comum de um contexto no contêiner (provider.php).
     */
    public static function chaveDoCaso(string $classe, string $contexto): string
    {
        return $classe . '@' . $contexto;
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
        if (!isset(self::TABELAS[$contexto])) {
            throw new \InvalidArgumentException('contexto: ' . $contexto);
        }

        return $this->container->get(self::chaveDoCaso($classe, $contexto));
    }

    private function dominios(): RepositorioDeDominiosJoomla
    {
        return $this->container->get(RepositorioDeDominiosJoomla::class);
    }

    private function moedas(): RepositorioDeMoedasJoomla
    {
        return $this->container->get(RepositorioDeMoedasJoomla::class);
    }
}
