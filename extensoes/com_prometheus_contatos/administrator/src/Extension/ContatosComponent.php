<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\Evento\OuveAbasDaFicha;
use Prometheus\Biblioteca\Evento\OuveDependenciasDoRegistro;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\OuveUsoDoValor;
use Prometheus\Biblioteca\Evento\RespondeLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Campo\FonteDeRelacao;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\CasosDeUsoComuns;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PedidoDeVinculo;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\ConsultaDosContatos;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\PosseTemporaria;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\UsoDosValores;
use Prometheus\Component\Contatos\Administrator\View\AbaDosContatos;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente dos Contatos (RD-03, RD-04, RS-20, manual 7.4): as pessoas das empresas, ligadas a uma ou mais delas com o
 * cargo em cada uma, a finalidade do tratamento e a anonimização a pedido do titular. É o serviço público
 * (ContatosService) e o rótulo do contato no campo de relação; acrescenta a aba Contatos à ficha da empresa e responde,
 * antes da exclusão definitiva de uma empresa, quantos contatos a citam.
 */
class ContatosComponent extends MVCComponent implements
    BootableExtensionInterface,
    ContatosService,
    FonteDeRelacao,
    SementeDoComponente,
    CasosDeUsoComuns,
    RegistrosComBloqueio,
    OuveUsoDoValor,
    OuveAbasDaFicha,
    OuveDependenciasDoRegistro,
    OuveLeituraDoRegistro
{
    use RespondeLeituraDoRegistro;

    protected const FICHAS_COM_HISTORICO = ['contato' => ''];

    /**
     * O Joomla deduziria com_contatos do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_contatos';

    /** Contexto do contato, para quem não enxerga os eventos da biblioteca (os controladores). */
    public const CONTEXTO = Contexto::CONTATOS_CONTATO;

    /** A anonimização, só do Administrador (PermissaoComMotivo::SO_DO_ADMINISTRADOR e o plg_user_prometheusgrupos). */
    public const ACAO_ANONIMIZAR = 'prometheus.anonimizar';

    /** Ação da ACL de cada tarefa com motivo da lista: as comuns e a anonimização. */
    public const ACOES_COM_MOTIVO = PermissaoComMotivo::ACOES + ['anonimizar' => self::ACAO_ANONIMIZAR];

    public const TABELAS = [Contexto::CONTATOS_CONTATO => Tabelas::CONTATOS];

    /** A página do site que confirma o pedido de privacidade: a visão, a tarefa e o prefixo do estado dela. */
    public const VISAO_DA_CONFIRMACAO  = 'confirmar';
    public const TAREFA_DA_CONFIRMACAO = 'confirmacao.confirmar';
    public const ESTADO_DA_CONFIRMACAO = self::OPCAO . '.confirmar';

    /** Contêiner filho onde o provider.php registrou os adaptadores e os casos de uso. */
    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;
    }

    public function tabelasComBloqueio(): array
    {
        return self::TABELAS;
    }

    public function porEmail(string $email): array
    {
        return $this->consulta()->porEmail($email);
    }

    public function exportar(array $ids): array
    {
        $this->carregarIdioma();

        return $this->servico()->exportar($ids);
    }

    public function anonimizar(array $ids, string $motivo): int
    {
        return $this->servico()->anonimizar($ids, $motivo);
    }

    public function impedimentoParaAnonimizar(array $ids): ?string
    {
        return $this->servico()->impedimentoParaAnonimizar($ids);
    }

    public function ligadosAEmpresa(int $empresaId): array
    {
        $this->carregarIdioma();

        return $this->servico()->ligadosAEmpresa($empresaId);
    }

    public function rotulo(string $entidade, int $id): ?string
    {
        if ($entidade !== 'contato') {
            return null;
        }

        $this->carregarIdioma();

        return $this->servico()->rotulo($id);
    }

    /**
     * @return  list<array{id: int, rotulo: string}>  Os contatos ativos com o texto no nome ou no e-mail.
     */
    public function buscar(string $texto, int $limite): array
    {
        return array_map(
            fn (array $c) => ['id' => $c['id'], 'rotulo' => $c['email'] === '' ? $c['nome'] : $c['nome'] . ' · '
                . $c['email']],
            $this->consulta()->buscar($texto, $limite)
        );
    }

    /**
     * "Vincular contato existente" (ficha da empresa), com o bloqueio do contato pego e devolvido aqui.
     *
     * @throws  \DomainException  A recusa do caso de uso.
     */
    public function vincular(PedidoDeVinculo $pedido): void
    {
        $this->container->get(PosseTemporaria::class)->executar(
            $pedido->contatoId,
            $pedido->usuarioId,
            fn () => $this->casos()->vincularContato()->executar($pedido)
        );
    }

    /**
     * @param   list<int>  $ids  Contatos (a página da lista, a ficha).
     *
     * @return  array<int, list<array{empresa_id: int, cargo: string}>>  Contato => as empresas dele, com o cargo.
     */
    public function empresasDosContatos(array $ids): array
    {
        return $this->consulta()->empresasDosContatos($ids);
    }

    public function ativos(array $ids): array
    {
        return $ids === [] ? [] : $this->consulta()->ativos($ids);
    }

    /**
     * @param   list<int>  $empresas  Empresas achadas pela busca.
     *
     * @return  list<int>  Os contatos ligados a uma delas (a busca da lista por empresa).
     */
    public function ligadosAs(array $empresas): array
    {
        return $this->consulta()->ligadosAs($empresas);
    }

    public function apagarTentativasVencidas(): int
    {
        return $this->casos()->apagarTentativasVencidas()->executar();
    }

    public function casos(): CasosDoComponente
    {
        return $this->container->get(CasosDoComponente::class);
    }

    public function usoDoValor(UsoDoValorEvent $event): void
    {
        $this->carregarIdioma();
        $uso = $this->container->get(UsoDosValores::class)->uso($event->getDominio(), $event->getCodigo());

        if ($uso !== null) {
            $event->addResult($uso);
        }
    }

    /** A aba Contatos da ficha da empresa, para quem consulta contatos. */
    public function abasDaFicha(AbasDaFichaEvent $event): void
    {
        if ($event->getContexto() !== Contexto::EMPRESAS_EMPRESA) {
            return;
        }

        if (!Factory::getApplication()->getIdentity()?->authorise('core.manage', self::OPCAO)) {
            return;
        }

        $this->carregarIdioma();
        $event->addResult(AbaDosContatos::aba($event->getIdDoRegistro(), $this->ligadosAEmpresa(
            $event->getIdDoRegistro()
        )));
    }

    /**
     * Antes da exclusão definitiva de uma empresa: os contatos ligados a ela, de qualquer situação (RF-BAS-002).
     */
    public function dependenciasDoRegistro(DependenciasDoRegistroEvent $event): void
    {
        if ($event->getContexto() !== Contexto::EMPRESAS_EMPRESA) {
            return;
        }

        $this->carregarIdioma();
        $dependencia = $this->servico()->dependenciaDaEmpresa($event->getIdDoRegistro());

        if ($dependencia !== null) {
            $event->addResult($dependencia);
        }
    }

    /**
     * @throws  \RuntimeException  Sem a Configuração ou as Regras, ou item que não gravou.
     */
    public function semear(): void
    {
        SementeDosContatos::doSistema($this->container->get(DatabaseInterface::class))->semear();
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

    /** Chave do caso de uso comum no contêiner (provider.php). */
    public static function chaveDoCaso(string $classe): string
    {
        return $classe . '@' . Contexto::CONTATOS_CONTATO;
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

        return $this->container->get(self::chaveDoCaso($classe));
    }

    private function carregarIdioma(): void
    {
        Factory::getApplication()->getLanguage()->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }

    private function consulta(): ConsultaDosContatos
    {
        return $this->container->get(ConsultaDosContatos::class);
    }

    private function servico(): ServicoDosContatos
    {
        return $this->container->get(ServicoDosContatos::class);
    }
}
