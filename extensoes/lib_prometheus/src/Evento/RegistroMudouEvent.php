<?php

namespace Prometheus\Biblioteca\Evento;

use Joomla\CMS\Event\AbstractImmutableEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * onPrometheusRegistroMudou: registros de um contexto mudaram de status (o plg_workflow_prometheus, depois do
 * histórico de cada transição) ou num campo que outros componentes acompanham (a área da prospecção, gravada à mão).
 * Quem ouve age na transação de quem gravou; a falha dele desfaz a gravação.
 */
final class RegistroMudouEvent extends AbstractImmutableEvent
{
    public const NOME = 'onPrometheusRegistroMudou';

    /**
     * @param   string     $contexto  Contexto dos registros (Contexto).
     * @param   list<int>  $ids       Registros que mudaram.
     */
    public function __construct(string $contexto, array $ids)
    {
        parent::__construct(self::NOME, ['contexto' => $contexto, 'ids' => $ids]);
    }

    public function getContexto(): string
    {
        return $this->arguments['contexto'];
    }

    /**
     * @return  list<int>
     */
    public function getIds(): array
    {
        return $this->arguments['ids'];
    }
}
