<?php

namespace Prometheus\Biblioteca\Joomla\Fluxo;

use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Auditoria\HistoricoNaoGravado;
use Prometheus\Biblioteca\Bloqueio\GravacaoSimultanea;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Único caminho de uma transição de registro do Prometheus (RN-73): o Workflow::executeTransition() do núcleo numa
 * transação, para que a mudança de estágio e o histórico de status (gravado pelo plg_workflow_prometheus no
 * onWorkflowAfterTransition) fiquem juntos. Se o histórico falha, o estágio volta. O plugin recusa a transição que
 * não passa por aqui (emAndamento()).
 *
 * Guarda também se a regra das transições já avisou a recusa, para quem chamou não somar a mensagem genérica, e se a
 * transição voltou porque outra gravação chegou no meio (GravacaoSimultanea), para quem chamou dizer isso à pessoa.
 */
final class TransicaoComHistorico
{
    private static int $abertas = 0;

    private static bool $recusaAvisada = false;

    private static bool $simultanea = false;

    /**
     * @param   Workflow           $fluxo         Fluxo do contexto.
     * @param   list<int>          $pks           Registros.
     * @param   int                $transicao     Transição pedida.
     * @param   DatabaseInterface  $db            Banco do Joomla.
     *
     * @return  bool  Se a transição foi feita, com o histórico.
     */
    public static function executar(Workflow $fluxo, array $pks, int $transicao, DatabaseInterface $db): bool
    {
        $feita               = false;
        self::$recusaAvisada = false;
        self::$simultanea    = false;
        self::$abertas++;

        try {
            (new TransacaoJoomla($db))->executar(function () use ($fluxo, $pks, $transicao, &$feita): void {
                $feita = $fluxo->executeTransition($pks, $transicao);
            });
        } catch (HistoricoNaoGravado $e) {
            $feita            = false;
            self::$simultanea = $e->getPrevious() instanceof GravacaoSimultanea;
        } finally {
            self::$abertas--;
        }

        return $feita;
    }

    public static function emAndamento(): bool
    {
        return self::$abertas > 0;
    }

    /**
     * A regra das transições recusou e já disse por quê.
     */
    public static function avisarRecusa(): void
    {
        self::$recusaAvisada = true;
    }

    public static function recusaAvisada(): bool
    {
        return self::$recusaAvisada;
    }

    /**
     * A última transição voltou porque outra gravação chegou no meio, e o banco desfez a transação inteira.
     */
    public static function simultanea(): bool
    {
        return self::$simultanea;
    }
}
