<?php

namespace Prometheus\Plugin\Workflow\Prometheus\Extension;

use Joomla\CMS\Event\Workflow\WorkflowTransitionEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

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
     * Estágio de cada registro antes da transição que passou na conferência: contexto => id => estágio.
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

        $pks         = array_map('intval', (array) $event->getArgument('pks'));
        $conferencia = new ConferenciaDosRequisitos($this->getApplication());

        if (!$conferencia->aprovar($contexto, $pks, (int) $event->getArgument('transition')->id)) {
            // Todos ou nenhum, como o núcleo: um registro pendente recusa a transição de todos os marcados.
            $event->setStopTransition(true);

            return;
        }

        $this->estagiosAntes[$contexto] = $conferencia->estagiosDe($event->getArgument('subject'), $pks);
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

        (new HistoricoDoStatus($this->getApplication()))->registrar(
            $contexto,
            $event->getArgument('transition'),
            array_map('intval', (array) $event->getArgument('pks')),
            $this->estagiosAntes[$contexto] ?? []
        );
        unset($this->estagiosAntes[$contexto]);
    }
}
