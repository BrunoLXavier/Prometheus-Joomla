<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Table\Usergroup;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Cria os grupos do Joomla que são os perfis do Prometheus (RF-ADM-005), pelo código estável de cada um. O código
 * acha os perfis de que depende pelas Opções, nunca pelo título (RF-ADM-006): o título é só o da criação.
 */
final class GruposDosPerfis
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Garante os grupos ainda não conhecidos. Código já conhecido não se toca, nem se o grupo foi excluído depois:
     * a atualização não recria o que o Administrador apagou. Sem código conhecido, um grupo de mesmo título sob o
     * mesmo pai (reinstalação, que não apaga grupos) é adotado em vez de duplicado.
     *
     * @param   array<string, array{titulo: string, pai: int|string}>  $definicoes  Por código, na ordem de criação;
     *          o pai é o id de um grupo do Joomla ou o código de um grupo definido antes.
     * @param   array<string, int>  $conhecidos  Código => id, das instalações anteriores.
     *
     * @return  array<string, int>  Os conhecidos mais os criados ou adotados agora.
     *
     * @throws  \RuntimeException  Com o código do grupo que não gravou; os anteriores ficam (a próxima instalação
     *                             retoma deste).
     */
    public function garantir(array $definicoes, array $conhecidos): array
    {
        foreach ($definicoes as $codigo => $definicao) {
            if (isset($conhecidos[$codigo])) {
                continue;
            }

            $pai = \is_int($definicao['pai']) ? $definicao['pai'] : ($conhecidos[$definicao['pai']] ?? 0);

            if (!$pai || !$this->existe($pai)) {
                continue;
            }

            $conhecidos[$codigo] = $this->adotarOuCriar($codigo, $definicao['titulo'], $pai);
        }

        return $conhecidos;
    }

    private function adotarOuCriar(string $codigo, string $titulo, int $pai): int
    {
        $grupo = new Usergroup($this->db);

        if ($grupo->load(['title' => $titulo, 'parent_id' => $pai])) {
            return (int) $grupo->id;
        }

        if (!$grupo->save(['title' => $titulo, 'parent_id' => $pai])) {
            throw new \RuntimeException($codigo);
        }

        return (int) $grupo->id;
    }

    private function existe(int $id): bool
    {
        $consulta = $this->db->createQuery()
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__usergroups'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (int) $this->db->setQuery($consulta)->loadResult() > 0;
    }
}
