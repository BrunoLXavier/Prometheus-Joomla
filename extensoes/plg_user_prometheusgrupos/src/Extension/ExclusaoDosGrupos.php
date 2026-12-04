<?php

namespace Prometheus\Plugin\User\Grupos\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A exclusão de um grupo (perfil) na trilha, como exclusão definitiva (RF-ADM-011): o id, o título e o pai de cada
 * grupo excluído. O núcleo exclui o grupo com os de baixo dele e só avisa do grupo escolhido: a árvore é lida antes, e
 * cada grupo dela que sumiu do banco tem o seu registro.
 */
final class ExclusaoDosGrupos
{
    private const CONTEXTO = 'com_users.group';

    /**
     * A árvore de cada grupo a excluir, lida antes da exclusão, até ela terminar.
     *
     * @var array<int, array<int, array{id: int, title: string, parent_id: int}>>
     */
    private array $arvores = [];

    public function __construct(
        private readonly TrilhaDosGrupos $trilha,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * @param   array<int, array{id: int, title: string, parent_id: int}>  $arvore  O grupo e os de baixo dele.
     */
    public function lerAntes(int $grupo, array $arvore): void
    {
        $this->arvores[$grupo] = $arvore;
    }

    public function registrar(int $grupo): void
    {
        $arvore = $this->arvores[$grupo] ?? [];
        unset($this->arvores[$grupo]);

        if ($arvore === []) {
            return;
        }

        $restantes = $this->restantes(array_keys($arvore));

        foreach (array_diff_key($arvore, $restantes) as $id => $valores) {
            $this->trilha->registrar(
                (new EventoDeAuditoria(
                    self::CONTEXTO,
                    $id,
                    AcaoAuditada::EXCLUSAO_DEFINITIVA,
                    $this->trilha->quemGrava()
                ))->comValores($valores, []),
                self::CONTEXTO . ' ' . $id
            );
        }
    }

    /**
     * @param   list<int>  $grupos
     *
     * @return  array<int, true>  Os grupos que ainda existem.
     */
    private function restantes(array $grupos): array
    {
        $db  = $this->db;
        $ids = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__usergroups'))
                ->whereIn($db->quoteName('id'), $grupos)
        )->loadColumn();

        return array_fill_keys(array_map('intval', $ids), true);
    }
}
