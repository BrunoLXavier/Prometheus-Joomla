<?php

namespace Prometheus\Component\Auditoria\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveAbasDaFicha;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\EncerrarBloqueio;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\RegistrarMudanca;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\RegistrarMudancaDeStatus;
use Prometheus\Component\Auditoria\Administrator\Infraestrutura\HistoricoDeStatusJoomla;
use Prometheus\Component\Auditoria\Administrator\Infraestrutura\MapaDosBloqueios;
use Prometheus\Component\Auditoria\Administrator\Infraestrutura\UltimoEventoJoomla;
use Prometheus\Component\Auditoria\Administrator\Model\EventosAntigos;
use Prometheus\Component\Auditoria\Administrator\Model\EventosModel;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente da Auditoria: a trilha (RD-05, RD-12, RS-08), o histórico de status (RN-73) e os bloqueios ativos
 * (RF-BAS-006). Serviço público (AuditoriaService) do plugin da auditoria e a aba Histórico das fichas dos outros
 * componentes, para quem lê a ficha (LeituraDoHistorico).
 */
class AuditoriaComponent extends MVCComponent implements
    BootableExtensionInterface,
    AuditoriaService,
    OuveAbasDaFicha
{
    /**
     * O Joomla deduziria com_auditoria do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_auditoria';

    /**
     * Nome de cada contexto conhecido na trilha (chave de idioma); o desconhecido aparece como está gravado.
     */
    public const REGISTROS = [
        Contexto::CONFIGURACAO_DOMINIO => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_DOMINIO',
        Contexto::CONFIGURACAO_VALOR   => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_VALOR',
        Contexto::CONFIGURACAO_MOEDA   => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_MOEDA',
        Contexto::CONFIGURACAO_COTACAO => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_COTACAO',
        Contexto::REGRAS_PARAMETRO     => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_PARAMETRO',
        Contexto::REGRAS_REQUISITO     => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_REQUISITO',
        Contexto::REGRAS_DISPENSA      => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_DISPENSA',
        Contexto::TERMOS_TERMO         => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_TERMO',
        Contexto::EMPRESAS_EMPRESA     => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_EMPRESA',
        Contexto::EMPRESAS_CONTRATO    => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_CONTRATO',
        Contexto::CONTATOS_CONTATO     => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_CONTATO',
        Contexto::PRIVACIDADE_PEDIDO   => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_PEDIDO_DE_PRIVACIDADE',
        Contexto::COLABORADORES_COLABORADOR => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_COLABORADOR',
        Contexto::COLABORADORES_FILA   => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_FILA',
        Contexto::PROSPECCOES_PROSPECCAO => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_PROSPECCAO',
        Contexto::DELEGACAO_DELEGACAO  => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_DELEGACAO',
        Contexto::DEMANDAS_DEMANDA     => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_DEMANDA',
        Contexto::DEMANDAS_RESPOSTA    => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_RESPOSTA',
        Contexto::DEMANDAS_VERSAO      => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_VERSAO',
        'com_users.group'              => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_GRUPO',
        'com_users.user'               => 'COM_PROMETHEUS_AUDITORIA_REGISTRO_USUARIO',
    ];

    /**
     * Quantos eventos a aba Histórico mostra; os outros estão na trilha.
     */
    private const EVENTOS_NA_ABA = 50;

    /**
     * Contêiner filho onde o provider.php registrou os casos de uso.
     */
    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;
    }

    public function registrarMudanca(EventoDeAuditoria $completo): void
    {
        $this->container->get(RegistrarMudanca::class)->executar($completo);
    }

    public function registrarMudancaDeStatus(MudancaDeStatus $mudanca): void
    {
        $this->container->get(RegistrarMudancaDeStatus::class)->executar($mudanca);
    }

    public function historicoDeStatus(string $contexto, int $registroId): array
    {
        return $this->container->get(HistoricoDeStatusJoomla::class)->doRegistro($contexto, $registroId);
    }

    public function ultimoEvento(string $contexto, int $registroId, string $acao): ?array
    {
        return (new UltimoEventoJoomla(Factory::getContainer()->get(DatabaseInterface::class)))
            ->doRegistro($contexto, $registroId, $acao);
    }

    public function contextoDaTabela(string $tabela): ?string
    {
        return $this->container->get(MapaDosBloqueios::class)->contextoDa($tabela);
    }

    public function tabelasBloqueaveis(): array
    {
        return $this->container->get(MapaDosBloqueios::class)->tabelas();
    }

    public function encerrarBloqueio(): EncerrarBloqueio
    {
        return $this->container->get(EncerrarBloqueio::class);
    }

    /**
     * A aba Histórico, com os eventos do registro (RD-12), para quem abre a ficha dele (LeituraDoHistorico).
     */
    public function abasDaFicha(AbasDaFichaEvent $event): void
    {
        $app     = Factory::getApplication();
        $usuario = $app->getIdentity();

        if (
            $usuario === null
            || !LeituraDoHistorico::permite($usuario, $event->getContexto(), $event->getIdDoRegistro())
        ) {
            return;
        }

        $app->getLanguage()->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);

        /** @var EventosModel $modelo */
        $modelo = $this->getMVCFactory()->createModel('Eventos', 'Administrator', ['ignore_request' => true]);
        $modelo->setState('filter.contexto', $event->getContexto());
        $modelo->setState('filter.registro_id', $event->getIdDoRegistro());
        $modelo->setState('filter.historico', true);
        $modelo->setState('list.start', 0);
        $modelo->setState('list.limit', self::EVENTOS_NA_ABA);

        $itens = $modelo->getItems();

        foreach ($itens as $item) {
            EventosAntigos::noHistorico($item, $event->getContexto());
            $item->motivo = MotivoNoHistorico::esconde($item, $usuario) ? '' : $item->motivo;
        }

        $html = LayoutHelper::render(
            'historico',
            ['itens' => $itens, 'total' => $modelo->getTotal()],
            JPATH_ADMINISTRATOR . '/components/' . self::OPCAO . '/layouts'
        );

        $event->addResult(new AbaDaFicha('historico', 'COM_PROMETHEUS_AUDITORIA_ABA_HISTORICO', 90, $html));
    }
}
