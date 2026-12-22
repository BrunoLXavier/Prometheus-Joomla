<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\CargaDoColaboradorEvent;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\Evento\DinheiroEmOutraMoedaEvent;
use Prometheus\Biblioteca\Evento\LeituraDoRegistroEvent;
use Prometheus\Biblioteca\Evento\OuveAbasDaFicha;
use Prometheus\Biblioteca\Evento\OuveCargaDoColaborador;
use Prometheus\Biblioteca\Evento\OuveDependenciasDoRegistro;
use Prometheus\Biblioteca\Evento\OuveDinheiroEmOutraMoeda;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\OuveProspeccoesAceitasDaRaiz;
use Prometheus\Biblioteca\Evento\OuveQualificacaoGravada;
use Prometheus\Biblioteca\Evento\OuveRegistroMudou;
use Prometheus\Biblioteca\Evento\OuveRequisitosDaTransicao;
use Prometheus\Biblioteca\Evento\OuveUsoDoValor;
use Prometheus\Biblioteca\Evento\ProspeccoesAceitasDaRaizEvent;
use Prometheus\Biblioteca\Evento\QualificacaoGravadaEvent;
use Prometheus\Biblioteca\Evento\RegistroMudouEvent;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\Joomla\Cotacao\BuscaDaPtax;
use Prometheus\Biblioteca\Joomla\NomeDoComponente;
use Prometheus\Biblioteca\Joomla\Saude\AvisoDeSaude;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ponte entre os componentes do Prometheus: o Joomla só entrega eventos a plugins, então este plugin ouve os eventos
 * do Prometheus e os repassa aos componentes ligados que os ouvem. Um componente que falha ao iniciar ou ao responder
 * vai para o log e não derruba os outros: a aba dele sai com aviso e a transição que dependia dele é recusada.
 */
final class Ficha extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;
    use TaskPluginTrait;
    use PaginaForaDoCache;

    /** As rotinas do agendador (TaskPluginTrait). */
    protected const TASKS_MAP = RenovacaoAgendada::ROTINAS;

    private const PREFIXO = 'com_prometheus_';

    /** Categoria do log (administrator/logs/prometheus.php). */
    private const LOG = 'prometheus';

    /** Evento de pergunta => a interface de quem responde e o método dela (repassarPergunta). */
    private const PERGUNTAS = [
        UsoDoValorEvent::NOME               => [OuveUsoDoValor::class, 'usoDoValor'],
        DinheiroEmOutraMoedaEvent::NOME     => [OuveDinheiroEmOutraMoeda::class, 'dinheiroEmOutraMoeda'],
        DependenciasDoRegistroEvent::NOME   => [OuveDependenciasDoRegistro::class, 'dependenciasDoRegistro'],
        ProspeccoesAceitasDaRaizEvent::NOME => [OuveProspeccoesAceitasDaRaiz::class, 'prospeccoesAceitasDaRaiz'],
        CargaDoColaboradorEvent::NOME       => [OuveCargaDoColaborador::class, 'cargaDoColaborador'],
        RegistroMudouEvent::NOME            => [OuveRegistroMudou::class, 'registroMudou'],
        LeituraDoRegistroEvent::NOME        => [OuveLeituraDoRegistro::class, 'leituraDoRegistro'],
    ];

    /** Grupo e elemento dos plugins carregados em toda requisição (carregarPlugins). */
    private const CARREGADOS = [
        ['content', 'prometheusauditoria'],
        ['user', 'prometheusgrupos'],
        ['user', 'prometheussenha'],
    ];

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterInitialise'               => 'carregarPlugins',
            'onAfterRoute'                    => 'depoisDaRota',
            'onAjaxPrometheusficha'           => 'responderAoAjax',
            AbasDaFichaEvent::NOME            => 'abasDaFicha',
            RequisitosDaTransicaoEvent::NOME  => 'requisitosDaTransicao',
            QualificacaoGravadaEvent::NOME    => 'qualificacaoGravada',
            'onTaskOptionsList'               => 'advertiseRoutines',
            'onExecuteTask'                   => 'standardRoutineHandler',
            'onPageCacheIsExcluded'           => 'foraDoCache',
        ] + array_fill_keys(array_keys(self::PERGUNTAS), 'repassarPergunta');
    }

    /**
     * index.php?option=com_ajax&group=system&plugin=prometheusficha&format=json&tarefa=ptax (POST, com token): o
     * "Buscar na PTAX" dos formulários. A falha inesperada volta como `erro`, nunca como exceção do PHP na tela.
     */
    public function responderAoAjax(AjaxEvent $event): void
    {
        $app = $this->getApplication();

        if ($app->getInput()->getCmd('tarefa', '') === BuscaDaPtax::TAREFA) {
            $event->addResult((new BuscaDaPtax())->responderSemExcecao($app));
        }
    }

    /**
     * Carrega em toda requisição os plugins do Prometheus que ouvem fora do próprio grupo: a gravação da ACL pelo AJAX
     * das permissões (com_config) e o lote de usuários só carregam os plugins de sistema, e sem isto a mudança de
     * permissão ficaria fora da trilha e sem a recusa da exclusão definitiva; a sessão da administração é conferida
     * a cada requisição (plg_user_prometheussenha).
     */
    public function carregarPlugins(): void
    {
        $despachante = $this->getApplication()->getDispatcher();

        foreach (self::CARREGADOS as [$grupo, $plugin]) {
            PluginHelper::importPlugin($grupo, $plugin, true, $despachante);
        }
    }

    /**
     * Falha aberta: a ficha abre sem a aba do componente que falhou (log e aviso); ver a ficha não depende de aba.
     */
    public function abasDaFicha(AbasDaFichaEvent $event): void
    {
        foreach ($this->componentesQue(OuveAbasDaFicha::class, $event->registrarFalha(...)) as $opcao => $componente) {
            $this->chamar($opcao, fn () => $componente->abasDaFicha($event), $event->registrarFalha(...));
        }

        foreach ($event->falhas() as $opcao) {
            $this->loadLanguage();
            $this->getApplication()->enqueueMessage(
                Text::sprintf('PLG_SYSTEM_PROMETHEUSFICHA_ABA_INDISPONIVEL', NomeDoComponente::de($opcao)),
                'warning'
            );
        }
    }

    /**
     * Falha fechada: o componente que falha fica anotado no evento e o plugin do fluxo recusa a transição que
     * dependia dele; sem a resposta, o requisito não se dá por cumprido.
     */
    public function requisitosDaTransicao(RequisitosDaTransicaoEvent $event): void
    {
        $event->confirmarPonte();

        foreach ($event->componentesPedidos() as $opcao) {
            $componente = $this->iniciar($opcao, OuveRequisitosDaTransicao::class);

            if ($componente === null) {
                $event->registrarFalha($opcao);

                continue;
            }

            $event->respondendo($opcao);
            $this->chamar($opcao, fn () => $componente->requisitosDaTransicao($event), $event->registrarFalha(...));
            $event->respondendo('');
        }
    }

    /**
     * As perguntas (exclusão definitiva, moeda base, empresa nova, carga) e o aviso de registro mudado: cada componente
     * que ouve responde no próprio evento. Falha das perguntas: fechada (a ação é recusada, porque sem a resposta
     * não se sabe se algo depende do registro). Falha do aviso: fechada para quem ouve (a exceção sobe e desfaz a
     * transição) e aberta para quem não inicia (já no log; é pulado, senão travaria toda transição).
     */
    public function repassarPergunta(Event $event): void
    {
        [$interface, $metodo] = self::PERGUNTAS[$event->getName()];
        $falhou               = $event instanceof RegistroMudouEvent ? static fn () => null : $this->recusar(...);

        foreach ($this->componentesQue($interface, $falhou) as $componente) {
            $componente->$metodo($event);
        }
    }

    /** Falha aberta: é só um aviso depois da gravação; a falha de quem ouve vai para o log e não a desfaz. */
    public function qualificacaoGravada(QualificacaoGravadaEvent $event): void
    {
        // Quem falha já foi para o log (iniciar, chamar); o questionário segue gravado.
        $registrar = static fn () => null;

        foreach ($this->componentesQue(OuveQualificacaoGravada::class, $registrar) as $opcao => $componente) {
            $this->chamar($opcao, fn () => $componente->qualificacaoGravada($event), $registrar);
        }
    }

    public function depoisDaRota(): void
    {
        IdiomaDoFluxo::carregar($this->getApplication());
        PrivacidadeSemLogin::levar($this->getApplication());
        (new AvisoDeSaude($this->getApplication(), $this->getDatabase()))->mostrar();
    }

    /**
     * A tarefa diária (TASKS_MAP): a renovação das vigências por ano civil e a retenção das tentativas (RotinaDiaria).
     */
    protected function renovar(ExecuteTaskEvent $event): int
    {
        $semFalha = (new RotinaDiaria($this->getApplication()))->executar($this->logTask(...));

        return $semFalha ? Status::OK : Status::KNOCKOUT;
    }

    /**
     * Componentes do Prometheus ligados que implementam a interface. Desligado no Gerenciador de Extensões fica fora,
     * porque o ComponentHelper só lista os ligados.
     *
     * @param   string                  $interface  Interface do ouvinte.
     * @param   callable(string): void  $falhou     Quem anota o componente que não iniciou.
     *
     * @return  array<string, object>  Opção => componente.
     */
    private function componentesQue(string $interface, callable $falhou): array
    {
        $componentes = [];

        foreach (array_keys(ComponentHelper::getComponents()) as $opcao) {
            if (!str_starts_with($opcao, self::PREFIXO)) {
                continue;
            }

            $componente = $this->iniciar($opcao);

            if ($componente === null) {
                $falhou($opcao);
            } elseif ($componente instanceof $interface) {
                $componentes[$opcao] = $componente;
            }
        }

        return $componentes;
    }

    /**
     * @param   string       $opcao      com_prometheus_<capacidade>.
     * @param   string|null  $interface  Interface que o componente tem de implementar; null aceita qualquer um.
     *
     * @return  object|null  O componente; null se não iniciou ou não implementa a interface (vai para o log).
     */
    private function iniciar(string $opcao, ?string $interface = null): ?object
    {
        try {
            if (!preg_match('/^' . self::PREFIXO . '[a-z0-9_]+$/', $opcao)) {
                throw new \InvalidArgumentException('opção fora do padrão');
            }

            $componente = $this->getApplication()->bootComponent($opcao);

            if ($interface !== null && !$componente instanceof $interface) {
                throw new \RuntimeException('não implementa ' . $interface);
            }

            return $componente;
        } catch (\Throwable $erro) {
            $this->registrarNoLog($opcao, $erro);

            return null;
        }
    }

    /**
     * Chama o ouvinte de um componente; o erro dele vai para o log e o componente é anotado como falho.
     *
     * @param   callable(string): void  $falhou  Quem anota.
     */
    private function chamar(string $opcao, \Closure $ouvinte, callable $falhou): void
    {
        try {
            $ouvinte();
        } catch (\Throwable $erro) {
            $this->registrarNoLog($opcao, $erro);
            $falhou($opcao);
        }
    }

    /**
     * Para as perguntas de uso (exclusão definitiva, troca da moeda base): sem a resposta de um componente, quem
     * perguntou não pode concluir que nada depende, e a ação é recusada.
     */
    private function recusar(string $opcao): never
    {
        throw new \RuntimeException('ponte: ' . $opcao);
    }

    private function registrarNoLog(string $opcao, \Throwable $erro): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, [self::LOG]);
        Log::add('ponte: ' . $opcao . ': ' . $erro::class . ': ' . $erro->getMessage(), Log::ERROR, self::LOG);
    }
}
