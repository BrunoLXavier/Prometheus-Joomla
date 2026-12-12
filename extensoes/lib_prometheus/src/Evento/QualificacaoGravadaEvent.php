<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusQualificacaoGravada: o com_prometheus_prospeccoes avisa que o questionário de qualificação gravou o
 * resultado (a área principal) de uma prospecção (RF-DEM-014). Só o questionário o dispara: a troca da área à mão,
 * na ficha, não (RF-DEL-009). Quem ouve age na transação de quem gravou; a falha dele vai para o log e não desfaz a
 * gravação.
 */
final class QualificacaoGravadaEvent extends AbstractImmutableEvent
{
    public const NOME = 'onPrometheusQualificacaoGravada';

    public function __construct(int $prospeccaoId)
    {
        parent::__construct(self::NOME, ['prospeccaoId' => $prospeccaoId]);
    }

    public function getProspeccaoId(): int
    {
        return $this->arguments['prospeccaoId'];
    }
}
