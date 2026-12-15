<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Inativacao\Transacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Transação do banco do Joomla. Dentro de outra transação vira ponto de salvamento: um START TRANSACTION aninhado
 * confirmaria a de fora no MySQL e no MariaDB (a transição com o histórico, TransicaoComHistorico).
 */
final class TransacaoJoomla implements Transacao
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function executar(\Closure $trabalho): void
    {
        $this->db->transactionStart(true);

        try {
            $trabalho();
            $this->db->transactionCommit(true);
        } catch (\Throwable $e) {
            try {
                $this->db->transactionRollback(true);
            } catch (\Throwable) {
                // O servidor já desfez tudo (impasse, leitura desatualizada): o ponto de salvamento não existe mais
                // (1305) e o driver não baixou a profundidade. O rollback completo zera a contagem, para a gravação
                // seguinte da requisição começar numa transação de verdade; vale o erro original, não o do ponto.
                $this->db->transactionRollback();
            }

            throw $e;
        }
    }
}
