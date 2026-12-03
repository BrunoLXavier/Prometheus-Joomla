<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Bloqueio\LiberacaoDoBloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tira o check-out nativo do registro (checked_out e checked_out_time), só se ainda é de quem o tinha, e o sinal de
 * vida dele em #__prometheus_bloqueio_sinal, se a tabela existe (dado técnico).
 */
final class LiberacaoDoBloqueioJoomla implements LiberacaoDoBloqueio
{
    /**
     * @param   DatabaseInterface      $db       Banco do Joomla.
     * @param   array<string, string>  $tabelas  Tabela de cada contexto (com_prometheus_x.entidade => #__tabela).
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly array $tabelas
    ) {
    }

    public function liberar(string $contexto, int $id, int $deQuem): bool
    {
        $tabela = $this->tabelas[$contexto] ?? throw new \InvalidArgumentException('contexto: ' . $contexto);
        $db     = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName($tabela))
                ->set($db->quoteName('checked_out') . ' = NULL')
                ->set($db->quoteName('checked_out_time') . ' = NULL')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('checked_out') . ' = :quem')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':quem', $deQuem, ParameterType::INTEGER)
        )->execute();

        if ($db->getAffectedRows() < 1) {
            return false;
        }

        $this->apagarSinal($contexto, $id);

        return true;
    }

    private function apagarSinal(string $contexto, int $id): void
    {
        $db = $this->db;

        if (!\in_array($db->replacePrefix(BloqueioJoomla::TABELA_DE_SINAIS), $db->getTableList(), true)) {
            return;
        }

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();
    }
}
