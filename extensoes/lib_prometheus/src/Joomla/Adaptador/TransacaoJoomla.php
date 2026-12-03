<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Inativacao\Transacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Transação do banco do Joomla.
 */
final class TransacaoJoomla implements Transacao
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function executar(\Closure $trabalho): void
    {
        $this->db->transactionStart();

        try {
            $trabalho();
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }
    }
}
