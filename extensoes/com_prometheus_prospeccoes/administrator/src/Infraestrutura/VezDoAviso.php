<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A vez de mandar o aviso do ticket de uma prospecção (decisão 8B): um bloqueio com nome do banco (GET_LOCK), da
 * conexão e não da transação, que não segura linha nenhuma e cai sozinho se a requisição morre no meio.
 */
final class VezDoAviso
{
    /** Quantos segundos a gravação espera a outra terminar de mandar o aviso da mesma prospecção. */
    private const ESPERA = 60;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  bool  Se tomou a vez (false: a espera passou, ou o banco não respondeu).
     */
    public function tomar(int $id): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            'SELECT GET_LOCK(' . $db->quote($this->nome($id)) . ', ' . self::ESPERA . ')'
        )->loadResult() === 1;
    }

    public function liberar(int $id): void
    {
        $db = $this->db;
        $db->setQuery('SELECT RELEASE_LOCK(' . $db->quote($this->nome($id)) . ')')->loadResult();
    }

    private function nome(int $id): string
    {
        return $this->db->getPrefix() . 'prometheus_ticket_aviso_' . $id;
    }
}
