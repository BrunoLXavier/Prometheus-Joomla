<?php

namespace Prometheus\Component\Auditoria\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Mvc\PerfilAdministrador;
use Prometheus\Component\Auditoria\Administrator\Model\EventosModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A anonimização apaga do contato o motivo da inativação, mas a trilha o guarda: no Histórico do contato anonimizado,
 * esse motivo só aparece ao Administrador (RD-04).
 */
final class MotivoNoHistorico
{
    /** Administrador do Prometheus, pela Configuração (PerfilAdministrador); sem ela, ninguém é. */
    private static function ehAdministrador(User $usuario): bool
    {
        $configuracao = Factory::getApplication()->bootComponent('com_prometheus_configuracao');

        return $configuracao instanceof PerfilAdministrador && $configuracao->ehAdministrador((int) $usuario->id);
    }

    public static function esconde(\stdClass $evento, User $usuario): bool
    {
        return $evento->contexto === Contexto::CONTATOS_CONTATO && $evento->acao === AcaoAuditada::INATIVACAO
            && self::anonimizado((int) $evento->registro_id) && !self::ehAdministrador($usuario);
    }

    private static function anonimizado(int $id): bool
    {
        $db       = Factory::getContainer()->get(DatabaseInterface::class);
        $contexto = Contexto::CONTATOS_CONTATO;
        $acao     = AcaoAuditada::ANONIMIZACAO;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(EventosModel::TABELA))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->where($db->quoteName('acao') . ' = :acao')
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':acao', $acao)
        )->loadResult() > 0;
    }
}
