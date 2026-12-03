<?php

namespace Prometheus\Plugin\User\Grupos\Extension;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A entrada e a saída de um usuário dos grupos (perfis) na trilha, como mudança de permissão (RS-08, RF-ADM-004): o
 * campo "grupos", com os títulos dos grupos do usuário antes e depois. Os grupos são lidos do banco antes e depois da
 * gravação.
 */
final class GruposDoUsuario
{
    private const CONTEXTO = 'com_users.user';

    /**
     * Grupos de cada usuário lidos antes da gravação, até ela terminar.
     *
     * @var array<int, array{grupos: string}>
     */
    private array $antes = [];

    public function __construct(
        private readonly TrilhaDosGrupos $trilha,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * @param   int  $usuario  O usuário que vai ser gravado; 0 (o novo) não tem grupos antes.
     */
    public function lerAntes(int $usuario): void
    {
        if ($usuario > 0) {
            $this->antes[$usuario] = $this->grupos($usuario);
        }
    }

    public function registrar(int $usuario, bool $novo): void
    {
        $antes = $novo ? [] : ($this->antes[$usuario] ?? null);
        unset($this->antes[$usuario]);

        if ($usuario > 0 && $antes !== null) {
            $this->comparar($usuario, $antes);
        }
    }

    /**
     * Os usuários lidos antes do lote.
     */
    public function registrarLidos(): void
    {
        foreach (array_keys($this->antes) as $usuario) {
            $this->registrar($usuario, false);
        }
    }

    /**
     * @param   array{grupos: string}  $antes
     */
    private function comparar(int $usuario, array $antes): void
    {
        $depois = $this->grupos($usuario);

        if ($depois === $antes) {
            return;
        }

        $this->trilha->registrar(
            (new EventoDeAuditoria(self::CONTEXTO, $usuario, AcaoAuditada::PERMISSAO, $this->trilha->quemGrava()))
                ->comValores($antes, $depois),
            self::CONTEXTO . ' ' . $usuario
        );
    }

    /**
     * @return  array{grupos: string}  Os títulos dos grupos do usuário, em ordem, separados por vírgula.
     */
    private function grupos(int $usuario): array
    {
        $db      = $this->db;
        $titulos = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('g.title'))
                ->from($db->quoteName('#__user_usergroup_map', 'm'))
                ->join(
                    'INNER',
                    $db->quoteName('#__usergroups', 'g'),
                    $db->quoteName('g.id') . ' = ' . $db->quoteName('m.group_id')
                )
                ->where($db->quoteName('m.user_id') . ' = :usuario')
                ->order($db->quoteName('g.title') . ' ASC')
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
        )->loadColumn();

        return ['grupos' => implode(', ', $titulos)];
    }
}
