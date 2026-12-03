<?php

namespace Prometheus\Plugin\Workflow\Prometheus\Extension;

use Joomla\CMS\Event\Workflow\WorkflowTransitionEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\Event\SubscriberInterface;
use Prometheus\Plugin\System\Ficha\Evento\RequisitoDaTransicao;
use Prometheus\Plugin\System\Ficha\Evento\RequisitosDaTransicaoEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Regra das transições: uma transição de registro do Prometheus só passa se todos os requisitos que as outras
 * extensões impõem estiverem cumpridos.
 */
final class Prometheus extends CMSPlugin implements SubscriberInterface
{
    /**
     * @var bool
     */
    protected $autoloadLanguage = true;

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return ['onWorkflowBeforeTransition' => 'conferirRequisitos'];
    }

    /**
     * Todo caminho do núcleo que executa uma transição (ficha, lista, nosso caso de uso) passa por
     * Workflow::executeTransition(), que dispara este evento. A mudança de estágio em lote não passa.
     *
     * @param   WorkflowTransitionEvent  $event  Transição pedida.
     *
     * @return  void
     */
    public function conferirRequisitos(WorkflowTransitionEvent $event): void
    {
        $contexto = (string) $event->getArgument('extension');

        if (!str_starts_with($contexto, 'com_prometheus_')) {
            return;
        }

        $transicao = (int) $event->getArgument('transition')->id;
        $recusada  = false;

        foreach ((array) $event->getArgument('pks') as $id) {
            $pedido = new RequisitosDaTransicaoEvent($contexto, (int) $id, $transicao);
            $this->getApplication()->getDispatcher()->dispatch($pedido->getName(), $pedido);

            foreach ($pedido->pendentes() as $requisito) {
                $this->avisarPendencia((int) $id, $requisito);
                $recusada = true;
            }
        }

        if ($recusada) {
            // Todos ou nenhum, como o núcleo: um registro pendente recusa a transição de todos os marcados.
            $event->setStopTransition(true);
        }
    }

    /**
     * @param   int                   $id         Registro.
     * @param   RequisitoDaTransicao  $requisito  Requisito não cumprido.
     *
     * @return  void
     */
    private function avisarPendencia(int $id, RequisitoDaTransicao $requisito): void
    {
        $descricao = htmlspecialchars($requisito->descricao, ENT_QUOTES, 'UTF-8');

        if ($requisito->link !== '') {
            $href      = htmlspecialchars(Route::_($requisito->link), ENT_QUOTES, 'UTF-8');
            $descricao = '<a href="' . $href . '">' . $descricao . '</a>';
        }

        $this->getApplication()->enqueueMessage(
            Text::sprintf('PLG_WORKFLOW_PROMETHEUS_REQUISITO_PENDENTE', $id, $descricao),
            'error'
        );
    }
}
