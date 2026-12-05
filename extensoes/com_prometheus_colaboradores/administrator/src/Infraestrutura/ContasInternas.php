<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\CMS\Access\Access;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As contas que se podem ligar a um colaborador (manual 7.2.16): usuários ativos (não bloqueados) de um grupo que
 * entra na administração (os perfis internos do Prometheus e o Administrador); o grupo Empresa / Parceiro convidado
 * fica de fora, mesmo para quem também está num grupo interno.
 */
final class ContasInternas
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   int  $grupoDaEmpresa  O grupo Empresa / Parceiro convidado (0 se não escolhido).
     *
     * @return  array<int, string>  Id => "Nome (login)", pelo nome.
     */
    public function contas(int $grupoDaEmpresa): array
    {
        $grupos = $this->gruposInternos();

        if ($grupos === []) {
            return [];
        }

        $db       = $this->db;
        $consulta = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('u.id') . ', ' . $db->quoteName('u.name') . ', '
                . $db->quoteName('u.username'))
            ->from($db->quoteName('#__users', 'u'))
            ->join('INNER', $db->quoteName('#__user_usergroup_map', 'm'), 'm.user_id = u.id')
            ->whereIn($db->quoteName('m.group_id'), $grupos)
            ->where($db->quoteName('u.block') . ' = 0')
            ->order($db->quoteName('u.name') . ' ASC');

        if ($grupoDaEmpresa > 0) {
            $consulta->where('u.id NOT IN (SELECT ' . $db->quoteName('e.user_id') . ' FROM '
                . $db->quoteName('#__user_usergroup_map', 'e') . ' WHERE ' . $db->quoteName('e.group_id')
                . ' = :empresa)')
                ->bind(':empresa', $grupoDaEmpresa, ParameterType::INTEGER);
        }

        $contas = [];

        foreach ($db->setQuery($consulta)->loadObjectList() as $linha) {
            $contas[(int) $linha->id] = $linha->name . ' (' . $linha->username . ')';
        }

        return $contas;
    }

    /**
     * @return  list<int>  Os grupos que entram na administração (core.login.admin, herdado ou não).
     */
    private function gruposInternos(): array
    {
        $db  = $this->db;
        $ids = $db->setQuery($db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__usergroups')))
            ->loadColumn();

        return array_values(array_filter(
            array_map('intval', $ids),
            fn (int $grupo) => (bool) Access::checkGroup($grupo, 'core.login.admin')
        ));
    }
}
