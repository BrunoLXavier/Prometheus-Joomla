<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Adaptador\ExpiracaoDoBloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O bloqueio de edição do contato (RF-BAS-003) para quem escreve nele fora da ficha dele (o "Vincular contato
 * existente" da ficha da empresa, o serviço público): pega o contato livre (check-out), executa e o devolve. Contato
 * aberto por outra pessoa fica com ela, e o caso de uso recusa (SemBloqueio); a posse vencida é encerrada antes, com
 * auditoria, como ao abrir a ficha (RF-BAS-005).
 */
final class PosseTemporaria
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  mixed  O que a ação devolve.
     */
    public function executar(int $contatoId, int $usuarioId, \Closure $acao): mixed
    {
        $pegou = $this->donoAtual($contatoId, $usuarioId) === 0 && $this->pegar($contatoId, $usuarioId);

        try {
            return $acao();
        } finally {
            if ($pegou) {
                $this->devolver($contatoId, $usuarioId);
            }
        }
    }

    /**
     * Encerra a posse vencida (com auditoria) antes de responder.
     *
     * @return  bool  Se outra pessoa tem o contato aberto para edição.
     */
    public function abertoPorOutro(int $contatoId, int $usuarioId): bool
    {
        $dono = $this->donoAtual($contatoId, $usuarioId);

        return $dono > 0 && $dono !== $usuarioId;
    }

    private function donoAtual(int $contatoId, int $usuarioId): int
    {
        $dono = $this->dono($contatoId);

        if ($dono > 0 && $dono !== $usuarioId) {
            (new ExpiracaoDoBloqueio($this->db, [Contexto::CONTATOS_CONTATO => Tabelas::CONTATOS]))
                ->encerrarSeVencido(Contexto::CONTATOS_CONTATO, $contatoId);
            $dono = $this->dono($contatoId);
        }

        return $dono;
    }

    private function dono(int $id): int
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('checked_out'))
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();
    }

    /**
     * Só pega se continua livre: a condição no UPDATE segura a corrida com quem abre a ficha agora.
     */
    private function pegar(int $id, int $usuario): bool
    {
        $db    = $this->db;
        $agora = Factory::getDate()->toSql();

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(Tabelas::CONTATOS))
                ->set($db->quoteName('checked_out') . ' = :usuario')
                ->set($db->quoteName('checked_out_time') . ' = :agora')
                ->where($db->quoteName('id') . ' = :id')
                ->where('(' . $db->quoteName('checked_out') . ' IS NULL OR ' . $db->quoteName('checked_out') . ' = 0)')
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
                ->bind(':agora', $agora)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();

        return $db->getAffectedRows() > 0;
    }

    /**
     * Só solta a posse que ainda é de quem agiu.
     */
    private function devolver(int $id, int $usuario): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(Tabelas::CONTATOS))
                ->set($db->quoteName('checked_out') . ' = NULL')
                ->set($db->quoteName('checked_out_time') . ' = NULL')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('checked_out') . ' = :usuario')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
        )->execute();
    }
}
