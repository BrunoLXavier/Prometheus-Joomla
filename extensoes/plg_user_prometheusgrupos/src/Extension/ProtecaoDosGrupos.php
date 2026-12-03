<?php

namespace Prometheus\Plugin\User\Grupos\Extension;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Se um grupo pode ser excluído (RF-ADM-009, RF-ADM-011): nem ele nem um grupo abaixo dele, que o núcleo excluiria
 * junto, pode ser um dos três perfis protegidos ou ter usuário.
 */
final class ProtecaoDosGrupos
{
    /** Quantos nomes a recusa lista; os outros entram na contagem. */
    private const NOMES_NA_RECUSA = 10;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   int                                                              $grupo   O grupo a excluir.
     * @param   array{administrador: int, coordenacao: int, empresa: int}|null  $perfis  Os grupos protegidos; null
     *          se não se sabe quais são.
     *
     * @return  string|null  O motivo da recusa, pronto para a tela; null se pode excluir.
     */
    public function recusa(int $grupo, ?array $perfis): ?string
    {
        if ($perfis === null) {
            return Text::_('PLG_USER_PROMETHEUSGRUPOS_PERFIS_INDISPONIVEIS');
        }

        $arvore     = array_column($this->arvore($grupo), 'title', 'id');
        $protegidos = array_intersect_key($arvore, array_flip(array_filter($perfis)));

        if ($protegidos !== []) {
            return Text::sprintf('PLG_USER_PROMETHEUSGRUPOS_GRUPO_PROTEGIDO', $this->escapar(reset($protegidos)));
        }

        $usuarios = $this->usuarios(array_keys($arvore));

        if ($usuarios === []) {
            return null;
        }

        $nomes  = array_map([$this, 'escapar'], \array_slice($usuarios, 0, self::NOMES_NA_RECUSA));
        $outros = \count($usuarios) - \count($nomes);
        $titulo = $this->escapar($arvore[$grupo] ?? '');

        return Text::sprintf('PLG_USER_PROMETHEUSGRUPOS_GRUPO_COM_USUARIOS', $titulo, implode(', ', $nomes))
            . ($outros > 0 ? ' ' . Text::plural('PLG_USER_PROMETHEUSGRUPOS_N_OUTROS', $outros) : '');
    }

    /**
     * @return  array<int, array{id: int, title: string, parent_id: int}>  O grupo e os de baixo dele, que o núcleo
     *          exclui junto, pelo id.
     */
    public function arvore(int $grupo): array
    {
        $db = $this->db;

        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['filho.id', 'filho.title', 'filho.parent_id']))
                ->from($db->quoteName('#__usergroups', 'pai'))
                ->join(
                    'INNER',
                    $db->quoteName('#__usergroups', 'filho'),
                    $db->quoteName('filho.lft') . ' >= ' . $db->quoteName('pai.lft')
                    . ' AND ' . $db->quoteName('filho.rgt') . ' <= ' . $db->quoteName('pai.rgt')
                )
                ->where($db->quoteName('pai.id') . ' = :grupo')
                ->bind(':grupo', $grupo, ParameterType::INTEGER)
        )->loadAssocList('id');

        return array_map(
            static fn (array $linha): array => [
                'id'        => (int) $linha['id'],
                'title'     => (string) $linha['title'],
                'parent_id' => (int) $linha['parent_id'],
            ],
            $linhas
        );
    }

    /**
     * @param   list<int>  $grupos
     *
     * @return  list<string>  Os nomes de quem está em algum dos grupos, sem repetir, em ordem.
     */
    private function usuarios(array $grupos): array
    {
        if ($grupos === []) {
            return [];
        }

        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName('u.name'))
                ->from($db->quoteName('#__user_usergroup_map', 'm'))
                ->join(
                    'INNER',
                    $db->quoteName('#__users', 'u'),
                    $db->quoteName('u.id') . ' = ' . $db->quoteName('m.user_id')
                )
                ->whereIn($db->quoteName('m.group_id'), $grupos)
                ->order($db->quoteName('u.name') . ' ASC')
        )->loadColumn();
    }

    private function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
