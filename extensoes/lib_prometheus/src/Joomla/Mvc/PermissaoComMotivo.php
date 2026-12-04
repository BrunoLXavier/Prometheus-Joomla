<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Quem pode inativar, reativar e excluir definitivamente (e as tarefas com motivo que um componente acrescenta): a ação
 * prometheus.* da ACL no componente e, nas SO_DO_ADMINISTRADOR, também o perfil Administrador (RD-14, RF-ACL-001),
 * mesmo que a ação tenha sido concedida a outro grupo. Sem o com_prometheus_configuracao para dizer quem é o
 * Administrador, essas são negadas.
 */
final class PermissaoComMotivo
{
    /**
     * Ação da ACL de cada tarefa.
     */
    public const ACOES = [
        'inativar'               => 'prometheus.inativar',
        'reativar'               => 'prometheus.reativar',
        'excluirDefinitivamente' => 'prometheus.excluir_definitivo',
    ];

    /**
     * Tarefas que só o perfil Administrador faz, mesmo com a ação concedida a outro grupo: a exclusão definitiva
     * (RD-14) e a anonimização do contato (RD-04, especificação da entrega 2).
     */
    public const SO_DO_ADMINISTRADOR = ['excluirDefinitivamente', 'anonimizar'];

    /**
     * @param   string                 $tarefa   Uma das chaves de ACOES (ou do mapa $acoes).
     * @param   User|null              $usuario  Quem age.
     * @param   string                 $opcao    Componente (com_prometheus_<capacidade>), onde a ação é conferida.
     * @param   array<string, string>  $acoes    Tarefa => ação da ACL; o padrão é ACOES. Um componente com dois
     *                                           cadastros de permissões diferentes passa as do outro (por exemplo,
     *                                           os contratos anteriores do com_prometheus_empresas).
     */
    public static function pode(string $tarefa, ?User $usuario, string $opcao, array $acoes = self::ACOES): bool
    {
        if ($usuario === null || !isset($acoes[$tarefa]) || !$usuario->authorise($acoes[$tarefa], $opcao)) {
            return false;
        }

        return !\in_array($tarefa, self::SO_DO_ADMINISTRADOR, true) || self::administrador((int) $usuario->id);
    }

    private static function administrador(int $usuarioId): bool
    {
        $configuracao = Factory::getApplication()->bootComponent(Fontes::CONFIGURACAO);

        return $configuracao instanceof PerfilAdministrador && $configuracao->ehAdministrador($usuarioId);
    }
}
