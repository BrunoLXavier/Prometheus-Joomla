<?php

namespace Prometheus\Plugin\Workflow\Prometheus\Extension;

use Joomla\CMS\Event\Workflow\WorkflowTransitionEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Prometheus\Biblioteca\Auditoria\HistoricoNaoGravado;
use Prometheus\Biblioteca\Bloqueio\GravacaoSimultanea;
use Prometheus\Biblioteca\Evento\RegistroMudouEvent;
use Prometheus\Biblioteca\Joomla\Fluxo\TransicaoComHistorico;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Regra das transições (RN-71, RN-73, RF-TEM-003): uma transição de registro do Prometheus só passa se os requisitos
 * cadastrados no com_prometheus_regras forem conferidos e cumpridos, e toda transição feita entra no histórico de
 * status do com_prometheus_auditoria. O que não se pode conferir recusa a transição.
 */
final class Prometheus extends CMSPlugin implements SubscriberInterface
{
    private const PREFIXO = 'com_prometheus_';

    /**
     * @var bool
     */
    protected $autoloadLanguage = true;

    /**
     * Estágio de cada registro antes da transição que passou na conferência: chave da transição (contexto, transição
     * e registros) => id => estágio.
     *
     * @var array<string, array<int, int|null>>
     */
    private array $estagiosAntes = [];

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onWorkflowBeforeTransition' => 'conferirRequisitos',
            'onWorkflowAfterTransition'  => 'registrarHistorico',
        ];
    }

    /**
     * Todo caminho do núcleo que executa uma transição (ficha, lista, nosso caso de uso) passa por
     * Workflow::executeTransition(), que dispara este evento. A mudança de estágio em lote não passa: as fichas do
     * Prometheus não têm lote (ControladorDeFicha, FluxoSemCategoria).
     *
     * @param   WorkflowTransitionEvent  $event  Transição pedida.
     *
     * @return  void
     */
    public function conferirRequisitos(WorkflowTransitionEvent $event): void
    {
        $contexto = (string) $event->getArgument('extension');

        if (!str_starts_with($contexto, self::PREFIXO)) {
            return;
        }

        if (!TransicaoComHistorico::emAndamento()) {
            // Fora da transação, o histórico poderia faltar depois da mudança de estágio (RN-73).
            $this->getApplication()->enqueueMessage(Text::_('PLG_WORKFLOW_PROMETHEUS_FORA_DA_TRANSACAO'), 'error');
            $this->recusar($event);

            return;
        }

        $pks         = array_map('intval', (array) $event->getArgument('pks'));
        $conferencia = new ConferenciaDosRequisitos($this->getApplication());

        if (!$conferencia->aprovar($contexto, $pks, (int) $event->getArgument('transition')->id)) {
            // Todos ou nenhum, como o núcleo: um registro pendente recusa a transição de todos os marcados.
            $this->recusar($event);

            return;
        }

        $this->estagiosAntes[self::chave($event)] = $conferencia->estagiosDe($event->getArgument('subject'), $pks);
    }

    /**
     * @param   WorkflowTransitionEvent  $event  Transição feita.
     *
     * @return  void
     */
    public function registrarHistorico(WorkflowTransitionEvent $event): void
    {
        $contexto = (string) $event->getArgument('extension');

        if (!str_starts_with($contexto, self::PREFIXO)) {
            return;
        }

        $chave = self::chave($event);
        $antes = $this->estagiosAntes[$chave] ?? [];
        unset($this->estagiosAntes[$chave]);

        // Lança HistoricoNaoGravado se não gravar: a TransicaoComHistorico desfaz a mudança de estágio.
        (new HistoricoDoStatus($this->getApplication()))->registrar(
            $contexto,
            $event->getArgument('transition'),
            array_map('intval', (array) $event->getArgument('pks')),
            $antes
        );

        $this->avisarMudanca($contexto, array_map('intval', (array) $event->getArgument('pks')));
    }

    /**
     * Na mesma transação, quem acompanha o status (a Delegação fecha a pendente da prospecção encerrada); se um deles
     * falha, a transição volta, como sem o histórico.
     *
     * @param   list<int>  $pks  Registros da transição.
     *
     * @throws  HistoricoNaoGravado
     */
    private function avisarMudanca(string $contexto, array $pks): void
    {
        try {
            $evento = new RegistroMudouEvent($contexto, $pks);
            $this->getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add('transição: ' . $erro::class . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');

            // A gravação simultânea não é falha de quem ouve: quem pediu a transição diz o motivo (simultanea()).
            if (!$erro instanceof GravacaoSimultanea) {
                $mensagem = Text::_('PLG_WORKFLOW_PROMETHEUS_DEPOIS_INDISPONIVEL');
                $this->getApplication()->enqueueMessage($mensagem, 'error');
                TransicaoComHistorico::avisarRecusa();
            }

            throw new HistoricoNaoGravado('depois da transição', 0, $erro);
        }
    }

    private function recusar(WorkflowTransitionEvent $event): void
    {
        $event->setStopTransition(true);
        TransicaoComHistorico::avisarRecusa();
    }

    private static function chave(WorkflowTransitionEvent $event): string
    {
        $pks = array_map('intval', (array) $event->getArgument('pks'));
        sort($pks);

        return $event->getArgument('extension') . '#' . (int) $event->getArgument('transition')->id . '#'
            . implode(',', $pks);
    }
}
