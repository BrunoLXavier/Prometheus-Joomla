<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A vez de mandar o aviso do ticket de uma prospecção (decisão 8B): um bloqueio com nome do banco (GET_LOCK), da
 * conexão e não da transação, que não segura linha nenhuma e cai sozinho se a requisição morre no meio. Roda depois
 * da gravação confirmada: o erro do banco aqui vai ao log prometheus.php e nunca vira página de erro.
 */
final class VezDoAviso
{
    /** Quantos segundos a gravação espera a outra terminar de mandar o aviso da mesma prospecção. */
    private const ESPERA = 20;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  bool  Se tomou a vez (false: a espera passou, ou o banco recusou).
     */
    public function tomar(int $id): bool
    {
        $db = $this->db;

        try {
            return (int) $db->setQuery(
                'SELECT GET_LOCK(' . $db->quote($this->nome($id)) . ', ' . self::ESPERA . ')'
            )->loadResult() === 1;
        } catch (ExecutionFailureException $erro) {
            $this->registrar($id, 'a vez de mandar não veio: ' . $erro->getMessage());

            return false;
        }
    }

    /**
     * Não lança: chamada num finally, a exceção daqui esconderia a de quem mandava.
     */
    public function liberar(int $id): void
    {
        $db = $this->db;

        try {
            $db->setQuery('SELECT RELEASE_LOCK(' . $db->quote($this->nome($id)) . ')')->loadResult();
        } catch (ExecutionFailureException $erro) {
            $this->registrar($id, 'a vez de mandar não foi devolvida (cai com a conexão): ' . $erro->getMessage());
        }
    }

    private function nome(int $id): string
    {
        return $this->db->getPrefix() . 'prometheus_ticket_aviso_' . $id;
    }

    private function registrar(int $id, string $mensagem): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add(
            'com_prometheus_prospeccoes: aviso do ticket da prospecção ' . $id . ': ' . $mensagem,
            Log::ERROR,
            'prometheus'
        );
    }
}
