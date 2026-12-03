<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Bloqueio\LiberacaoDoBloqueio;
use Prometheus\Biblioteca\Bloqueio\Posse;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tira o check-out nativo do registro (checked_out e checked_out_time) e o sinal de vida dele em
 * #__prometheus_bloqueio_sinal (dado técnico). Um UPDATE só, condicionado à posse lida: mesma pessoa, mesmo
 * checked_out_time e nenhum sinal mais novo; assim a tarefa agendada não encerra a posse que recebeu sinal entre a
 * leitura e a gravação.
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

    public function liberar(string $contexto, int $id, Posse $comoLida): bool
    {
        $tabela = $this->tabelas[$contexto] ?? throw new \InvalidArgumentException('contexto: ' . $contexto);
        $db     = $this->db;
        $quem   = $comoLida->usuarioId;
        $query  = $db->createQuery()
            ->update($db->quoteName($tabela))
            ->set($db->quoteName('checked_out') . ' = NULL')
            ->set($db->quoteName('checked_out_time') . ' = NULL')
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('checked_out') . ' = :quem')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':quem', $quem, ParameterType::INTEGER);

        $this->mesmoDesde($query, $comoLida);

        if ($this->temSinais()) {
            $this->semSinalMaisNovo($query, $contexto, $id, $comoLida);
        }

        $db->setQuery($query)->execute();

        if ($db->getAffectedRows() < 1) {
            return false;
        }

        $this->apagarSinal($contexto, $id);

        return true;
    }

    private function mesmoDesde(QueryInterface $query, Posse $comoLida): void
    {
        $coluna = $this->db->quoteName('checked_out_time');

        if ($comoLida->desde === null) {
            $query->where($coluna . ' IS NULL');

            return;
        }

        $desde = $comoLida->desde->format('Y-m-d H:i:s');
        $query->where($coluna . ' = :desde')->bind(':desde', $desde);
    }

    private function semSinalMaisNovo(QueryInterface $query, string $contexto, int $id, Posse $comoLida): void
    {
        $db       = $this->db;
        $quem     = $comoLida->usuarioId;
        $subquery = $db->createQuery()
            ->select('1')
            ->from($db->quoteName(BloqueioJoomla::TABELA_DE_SINAIS))
            ->where($db->quoteName('contexto') . ' = :sinal_contexto')
            ->where($db->quoteName('registro_id') . ' = :sinal_id')
            ->where($db->quoteName('usuario_id') . ' = :sinal_quem');
        $query->bind(':sinal_contexto', $contexto)
            ->bind(':sinal_id', $id, ParameterType::INTEGER)
            ->bind(':sinal_quem', $quem, ParameterType::INTEGER);

        if ($comoLida->ultimoSinal !== null) {
            $sinal = $comoLida->ultimoSinal->format('Y-m-d H:i:s');
            $subquery->where($db->quoteName('ultimo_sinal') . ' > :sinal_lido');
            $query->bind(':sinal_lido', $sinal);
        }

        $query->where('NOT EXISTS (' . $subquery . ')');
    }

    private function temSinais(): bool
    {
        return \in_array($this->db->replacePrefix(BloqueioJoomla::TABELA_DE_SINAIS), $this->db->getTableList(), true);
    }

    private function apagarSinal(string $contexto, int $id): void
    {
        $db = $this->db;

        if (!$this->temSinais()) {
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
