<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O estágio do com_workflow de cada status da prospecção, pelo id, como a semente o gravou ao criar o fluxo. O título
 * do estágio é só o nome que o Administrador vê e pode trocar no com_workflow; o plg_workflow_prometheus e os
 * requisitos (#__prometheus_regras_requisito_transicao) também identificam estágio e transição pelo id.
 */
final class EstagiosDoFluxo
{
    /** @var array<string, int>|null  Status => id do estágio, lido uma vez por instância. */
    private ?array $mapa = null;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array<string, int>  Status => id do estágio.
     */
    public function mapa(): array
    {
        if ($this->mapa === null) {
            $db         = $this->db;
            $linhas     = $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName(['status', 'estagio_id']))
                    ->from($db->quoteName(Tabelas::ESTAGIOS))
            )->loadObjectList();
            $this->mapa = [];

            foreach ($linhas as $linha) {
                $this->mapa[(string) $linha->status] = (int) $linha->estagio_id;
            }
        }

        return $this->mapa;
    }

    /**
     * @return  string|null  O status do estágio; null se o estágio não é de um status da prospecção.
     */
    public function status(int $estagioId): ?string
    {
        $status = array_search($estagioId, $this->mapa(), true);

        return $status === false ? null : $status;
    }

    /**
     * @return  int  O id do estágio do status; 0 se o fluxo não o tem.
     */
    public function estagio(string $status): int
    {
        return $this->mapa()[$status] ?? 0;
    }

    /**
     * @param   list<string>  $status  Os status.
     *
     * @return  list<int>  Os ids dos estágios que o fluxo tem.
     */
    public function estagios(array $status): array
    {
        return array_values(array_filter(array_map(fn (string $s) => $this->estagio($s), $status)));
    }

    /**
     * Grava o mapa (só os status que ainda não têm estágio).
     *
     * @param   array<string, int>  $mapa  Status => id do estágio.
     */
    public function gravar(array $mapa): void
    {
        foreach (array_diff_key($mapa, $this->mapa()) as $status => $estagioId) {
            $linha = (object) ['status' => $status, 'estagio_id' => $estagioId];
            $this->db->insertObject(Tabelas::ESTAGIOS, $linha);
        }

        $this->mapa = null;
    }
}
