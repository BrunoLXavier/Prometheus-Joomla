<?php

namespace Prometheus\Component\Empresas\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\OuveUsoDoValor;
use Prometheus\Biblioteca\Evento\RespondeLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Campo\FonteDeRelacao;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\CasosDeUsoComuns;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ParametroSemVigencia;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\ConsultaDasEmpresas;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\DivisoesDaCnae;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\UsoDosValores;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente das Empresas (RF-ORG-001 a 007, RN-25): empresas pela raiz do CNPJ, sigla da raiz, CNAE e segmento,
 * contratos anteriores e empresa nova. É o serviço público que os Contatos e a entrega 3 alcançam por bootComponent()
 * (EmpresasService, e o rótulo da empresa no campo de relação), e os casos de uso que os controladores pedem
 * (CasosDoComponente).
 */
class EmpresasComponent extends MVCComponent implements
    BootableExtensionInterface,
    EmpresasService,
    FonteDeRelacao,
    SementeDoComponente,
    CasosDeUsoComuns,
    RegistrosComBloqueio,
    OuveUsoDoValor,
    OuveLeituraDoRegistro
{
    use RespondeLeituraDoRegistro;

    protected const FICHAS_COM_HISTORICO = ['empresa' => '', 'contrato' => ''];

    /**
     * O Joomla deduziria com_empresas do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_empresas';

    /** A ordem do CNPJ da matriz, para as telas e os modelos (que não leem o domínio). */
    public const ORDEM_DA_MATRIZ = Cnpj::ORDEM_DA_MATRIZ;

    /** O CNPJ gravado (IN RFB 2.229/2024), para a tabela, que não usa o domínio. */
    public const FORMATO_DO_CNPJ = Cnpj::FORMATO;

    /**
     * Contextos dos cadastros, para quem não enxerga os eventos da biblioteca (os controladores).
     */
    public const CONTEXTO_EMPRESA  = Contexto::EMPRESAS_EMPRESA;
    public const CONTEXTO_CONTRATO = Contexto::EMPRESAS_CONTRATO;

    /**
     * Contextos dos cadastros => tabela.
     */
    public const TABELAS = [
        Contexto::EMPRESAS_EMPRESA  => Tabelas::EMPRESAS,
        Contexto::EMPRESAS_CONTRATO => Tabelas::CONTRATOS,
    ];

    /**
     * Ação da ACL de cada tarefa com motivo da lista dos contratos anteriores: criar, editar, inativar e reativar são
     * de quem mantém contratos (Coordenação, PMO de PDI, Financeiro / Controladoria e Administrador); a exclusão
     * definitiva é a de todo cadastro, do Administrador.
     */
    public const ACAO_DO_CONTRATO  = 'prometheus.contrato_manter';
    public const ACOES_DO_CONTRATO = [
        'inativar'               => self::ACAO_DO_CONTRATO,
        'reativar'               => self::ACAO_DO_CONTRATO,
        'excluirDefinitivamente' => 'prometheus.excluir_definitivo',
    ];

    /**
     * Contêiner filho onde o provider.php registrou os adaptadores e os casos de uso.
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

    public function empresa(int $id): ?array
    {
        return $this->consulta()->empresa($id);
    }

    public function empresas(array $ids): array
    {
        return $this->consulta()->empresas($ids);
    }

    public function ativa(int $id): bool
    {
        return ($this->consulta()->empresa($id)['situacao'] ?? '') === 'ativo';
    }

    public function buscar(string $texto, int $limite = 20): array
    {
        return $this->consulta()->buscar($texto, $limite);
    }

    public function ordemPelaRazaoSocial(array $ids): array
    {
        return $this->consulta()->ordemPelaRazaoSocial($ids);
    }

    public function sigla(string $raiz): ?string
    {
        return $this->casos()->siglas(0)->daRaiz($raiz);
    }

    public function daRaiz(string $raiz): array
    {
        return $this->consulta()->idsDaRaiz($raiz);
    }

    /**
     * @return  array{sigla: string|null, matriz: string|null, unidades: int}  O quadro "Raiz do CNPJ" da empresa nova.
     */
    public function resumoDaRaiz(string $raiz): array
    {
        return $this->consulta()->resumoDaRaiz($raiz);
    }

    public function rotulo(string $entidade, int $id): ?string
    {
        $empresa = $entidade === 'empresa' ? $this->consulta()->empresa($id) : null;

        return $empresa === null ? null : ConsultaDasEmpresas::rotulo($empresa);
    }

    /**
     * @return  string|null  O código do segmento (a seção da CNAE, RF-ORG-007); null sem CNAE ou fora da tabela.
     */
    public function segmento(?string $cnae): ?string
    {
        return $this->container->get(DivisoesDaCnae::class)->secao($cnae);
    }

    /**
     * Empresa nova (RN-25), para o quadro "Registro" da ficha.
     *
     * @return  array{nova: bool, contrato: string|null, anos: int}|null  O contrato que a faz não ser nova (AAAA-MM-DD;
     *          null se não há); null sem o parâmetro cliente.anos_cliente_novo vigente.
     */
    public function empresaNova(string $raiz): ?array
    {
        try {
            $resultado = $this->casos()->consultarEmpresaNova()->executar($raiz);
        } catch (ParametroSemVigencia) {
            return null;
        }

        return [
            'nova'     => $resultado->nova,
            'contrato' => $resultado->contratoMaisRecente?->format('Y-m-d'),
            'anos'     => $resultado->anos,
        ];
    }

    public function casos(): CasosDoComponente
    {
        return $this->container->get(CasosDoComponente::class);
    }

    public function usoDoValor(UsoDoValorEvent $event): void
    {
        $uso = $this->container->get(UsoDosValores::class)->uso($event->getDominio(), $event->getCodigo());

        if ($uso !== null) {
            $event->addResult($uso);
        }
    }

    /**
     * @throws  \RuntimeException  Sem a Configuração ou as Regras, ou item que não gravou.
     */
    public function semear(): void
    {
        $app          = Factory::getApplication();
        $configuracao = $app->bootComponent('com_prometheus_configuracao');
        $regras       = $app->bootComponent('com_prometheus_regras');

        if (!$configuracao instanceof ConfiguracaoService || !$regras instanceof RegrasService) {
            throw new \RuntimeException(self::OPCAO . ': a semente exige a Configuração e as Regras');
        }

        (new SementeDasEmpresas(
            $configuracao,
            $regras,
            new CodigosSemeadosJoomla($this->container->get(DatabaseInterface::class), Tabelas::SEMEADOS),
            $this->container->get(DivisoesDaCnae::class)
        ))->semear();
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

    private function consulta(): ConsultaDasEmpresas
    {
        return $this->container->get(ConsultaDasEmpresas::class);
    }
}
