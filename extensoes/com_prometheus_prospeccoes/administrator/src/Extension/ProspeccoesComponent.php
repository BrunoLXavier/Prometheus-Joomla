<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Workflow\WorkflowServiceInterface;
use Joomla\CMS\Workflow\WorkflowServiceTrait;
use Joomla\Database\DatabaseDriver;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\Evento\OuveDependenciasDoRegistro;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\OuveProspeccoesAceitasDaRaiz;
use Prometheus\Biblioteca\Evento\OuveRequisitosDaTransicao;
use Prometheus\Biblioteca\Evento\OuveUsoDoValor;
use Prometheus\Biblioteca\Evento\ProspeccoesAceitasDaRaizEvent;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;
use Prometheus\Biblioteca\Evento\RespondeLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Campo\BuscaDeRelacao;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\AvisosDoTicketJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\AceitasDaRaiz;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ConsultaDasProspeccoes;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EmpresasJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EstagiosDoFluxo;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\FluxoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente das Prospecções (manual, seção 7.4; RF-PRO-001 a 014): o registro, a ficha com a régua e o quadro da
 * etapa, o fluxo "Prospecção" no com_workflow e os requisitos das transições, que ele mesmo confere. É o serviço
 * público para as Demandas e a Delegação, o rótulo da prospecção em outras telas e responde a quem pergunta se
 * empresa, contato, colaborador ou valor de domínio é usado por uma prospecção.
 */
class ProspeccoesComponent extends MVCComponent implements
    BootableExtensionInterface,
    WorkflowServiceInterface,
    ProspeccoesService,
    BuscaDeRelacao,
    SementeDoComponente,
    RegistrosComBloqueio,
    OuveRequisitosDaTransicao,
    OuveDependenciasDoRegistro,
    OuveProspeccoesAceitasDaRaiz,
    OuveUsoDoValor,
    OuveLeituraDoRegistro
{
    use WorkflowServiceTrait;
    use ServicoDasProspeccoes;
    use ServicoDaAceita;
    use FonteDaProspeccao;
    use RespondeLeituraDoRegistro;

    protected const FICHAS_COM_HISTORICO = ['prospeccao' => ''];

    /** O Joomla deduziria com_prospeccoes do namespace; controladores e modelos a repassam na constante OPCAO. */
    public const OPCAO = 'com_prometheus_prospeccoes';

    public const CONTEXTO = Contexto::PROSPECCOES_PROSPECCAO;

    public const TABELAS = [Contexto::PROSPECCOES_PROSPECCAO => Tabelas::PROSPECCOES];

    /** As etapas, na ordem da régua. */
    public const ETAPAS = Etapas::ORDEM;

    /** Código do requisito => seção da ficha onde se cumpre. */
    public const SECOES_DOS_REQUISITOS = RequisitosDasTransicoes::SECOES;

    /** Para a tela: as seções que se editam na prospecção encerrada e as decisões da Coordenação que a encerram. */
    public const SECOES_EDITAVEIS_NO_FINAL = Etapas::SECOES_EDITAVEIS_NO_FINAL;
    public const DECISOES_QUE_ENCERRAM     = [DecisaoDaCoordenacao::FORA, DecisaoDaCoordenacao::ENCAMINHAR];

    /**
     * Para a tela: os status finais sem conversão (RN-21), a causa que cada decisão que encerra sugere e o fuso em que
     * o domínio lê as datas (o "hoje" das datas sugeridas, America/Sao_Paulo).
     */
    public const SEM_CONVERSAO  = Etapas::SEM_CONVERSAO;
    public const CAUSA_SUGERIDA = DecisaoDaCoordenacao::CAUSA_SUGERIDA;
    public const FUSO           = Temperatura::FUSO;

    /**
     * Sem categorias, lote nem associações: o fluxo é o único recurso do núcleo em uso.
     *
     * @var array<string, mixed>
     */
    protected $supportedFunctionality = [];

    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;

        // Os títulos do fluxo, dos estágios e das transições ficam no .sys.ini: o com_workflow e a régua os mostram.
        Factory::getApplication()->getLanguage()
            ->load(self::OPCAO . '.sys', JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }

    public function tabelasComBloqueio(): array
    {
        return self::TABELAS;
    }

    /**
     * @return  array<string, string>
     */
    public function getWorkflowContexts(): array
    {
        return [self::CONTEXTO => Text::_('COM_PROMETHEUS_PROSPECCOES')];
    }

    public function getCategoryWorkflowContext(?string $section = null): string
    {
        return self::CONTEXTO;
    }

    public function getWorkflowTableBySection(?string $section = null): string
    {
        return Tabelas::PROSPECCOES;
    }

    /**
     * A interface do núcleo declara integer[], mas o núcleo passa as linhas da tabela das transições.
     *
     * @param   array<mixed>  $transitions  Transições candidatas.
     * @param   int           $pk           Estágio atual.
     *
     * @return  array<mixed>
     */
    public function filterTransitions(array $transitions, int $pk): array
    {
        return $transitions;
    }

    /**
     * Confere, no registro como está gravado (dentro da transação da transição), os requisitos pedidos a este
     * componente.
     */
    public function requisitosDaTransicao(RequisitosDaTransicaoEvent $event): void
    {
        if ($event->getContexto() !== self::CONTEXTO) {
            return;
        }

        $this->carregarIdioma();
        $id = $event->getIdDoRegistro();
        RequisitosDasTransicoes::responder($event, $id, $this->casos()->repositorio()->foto($id));
    }

    public function dependenciasDoRegistro(DependenciasDoRegistroEvent $event): void
    {
        $this->dependencia($event, $this->consulta()->citacoes($event->getContexto(), $event->getIdDoRegistro()));
    }

    /** Empresa nova (RN-25): as prospecções da raiz aceitas no período. */
    public function prospeccoesAceitasDaRaiz(ProspeccoesAceitasDaRaizEvent $event): void
    {
        $db      = $this->container->get(DatabaseDriver::class);
        $aceitas = new AceitasDaRaiz($db, new EmpresasJoomla(), $this->estagios());
        $event->addResult($aceitas->desde($event->getRaiz(), $event->getInicio()));
    }

    public function usoDoValor(UsoDoValorEvent $event): void
    {
        $this->dependencia($event, $this->consulta()->usoDoValor($event->getDominio(), $event->getCodigo()));
    }

    private function dependencia(DependenciasDoRegistroEvent|UsoDoValorEvent $event, int $quantas): void
    {
        if ($quantas > 0) {
            $this->carregarIdioma();
            $event->addResult(new Dependencia(
                Text::_('COM_PROMETHEUS_PROSPECCOES_DEPENDENCIA'),
                $quantas,
                Route::_('index.php?option=' . self::OPCAO . '&view=prospeccoes', false)
            ));
        }
    }

    /**
     * @throws  \RuntimeException  Sem a Configuração, ou fluxo, domínio ou requisito que não gravou.
     */
    public function semear(): void
    {
        $app          = Factory::getApplication();
        $configuracao = $app->bootComponent('com_prometheus_configuracao');
        // Sem o ComponentHelper: na instalação do pacote, a lista dele não tem as Regras recém-instaladas.
        $regras       = $app->bootComponent('com_prometheus_regras');

        if (!$configuracao instanceof ConfiguracaoService) {
            throw new \RuntimeException(self::OPCAO . ': a semente exige a Configuração');
        }

        $db         = $this->container->get(DatabaseDriver::class);
        $marcas     = new CodigosSemeadosJoomla($db, Tabelas::SEMEADOS);
        $transicoes = (new FluxoDaSemente($db, $this->estagios(), $marcas))->semear();

        (new SementeDasProspeccoes(
            $configuracao,
            $regras instanceof RegrasService ? $regras : null,
            $marcas,
            new AvisosDoTicketJoomla($db)
        ))->semear($transicoes);
    }

    /**
     * @return  array{proximo: ?string, principal: int, aceite: bool, itens: list<array<string, mixed>>,
     *                outras: list<array{id: int, titulo: string, para: string, final: bool}>,
     *                semConferencia: list<string>}  O quadro atual.
     */
    public function quadro(int $id, string $status): array
    {
        $this->carregarIdioma();

        return QuadroDaEtapa::comRegras($this->container->get(DatabaseDriver::class), $this->estagios())
            ->de($id, $status);
    }

    /**
     * @return  array<string, mixed>|null  A empresa como o cadastro das Empresas a devolve.
     */
    public function empresa(int $empresaId): ?array
    {
        return (new EmpresasJoomla())->dados($empresaId);
    }

    /**
     * @return  string|null  O código do status do estágio do com_workflow, pelo id.
     */
    public function statusDoEstagio(int $estagioId): ?string
    {
        return $this->estagios()->status($estagioId);
    }

    /**
     * @return  list<int>  Os estágios da etapa (a Encerramento junta os finais); vazio sem etapa.
     */
    public function estagiosDaEtapa(string $etapa): array
    {
        $status = $etapa === Etapas::ENCERRAMENTO ? Etapas::FINAIS
            : (\in_array($etapa, Etapas::ORDEM, true) ? [$etapa] : []);

        return $this->estagios()->estagios($status);
    }

    /**
     * @return  list<string>  Os status a que a transição fora do quadro leva a partir deste; nenhum se ele é final.
     */
    public function destinosDaExcecao(string $status): array
    {
        if (Etapas::final($status)) {
            return [];
        }

        $fluxo = new FluxoJoomla($this->container->get(DatabaseDriver::class), $this->estagios());

        return array_values(array_filter(
            Etapas::STATUS,
            fn (string $para) => $para !== $status && $fluxo->excecaoPara($para) !== null
        ));
    }

    public function estagios(): EstagiosDoFluxo
    {
        return $this->container->get(EstagiosDoFluxo::class);
    }

    public function casos(): CasosDoComponente
    {
        return $this->container->get(CasosDoComponente::class);
    }

    public function consulta(): ConsultaDasProspeccoes
    {
        return $this->container->get(ConsultaDasProspeccoes::class);
    }

    private function carregarIdioma(): void
    {
        Factory::getApplication()->getLanguage()->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }
}
