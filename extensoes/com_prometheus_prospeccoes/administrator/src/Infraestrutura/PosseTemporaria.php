<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Adaptador\ExpiracaoDoBloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O bloqueio de edição da prospecção (RF-BAS-003) para quem escreve nela fora da edição de uma seção (a mudança de
 * status do quadro, o serviço público): pega a prospecção livre (check-out), executa e a devolve. Prospecção aberta
 * por outra pessoa fica com ela, e o caso de uso recusa (SemBloqueio); a posse vencida é encerrada antes, com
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
    public function executar(int $prospeccaoId, int $usuarioId, \Closure $acao): mixed
    {
        $pegou = $this->donoAtual($prospeccaoId, $usuarioId) === 0 && $this->pegar($prospeccaoId, $usuarioId);

        try {
            return $acao();
        } finally {
            if ($pegou) {
                $this->devolver($prospeccaoId, $usuarioId);
            }
        }
    }

    /**
     * Encerra a posse vencida (com auditoria) antes de responder.
     *
     * @return  bool  Se outra pessoa tem a prospecção aberta para edição.
     */
    public function abertoPorOutro(int $prospeccaoId, int $usuarioId): bool
    {
        $dono = $this->donoAtual($prospeccaoId, $usuarioId);

        return $dono > 0 && $dono !== $usuarioId;
    }

    private function donoAtual(int $prospeccaoId, int $usuarioId): int
    {
        $dono = $this->dono($prospeccaoId);

        if ($dono > 0 && $dono !== $usuarioId) {
            (new ExpiracaoDoBloqueio($this->db, [Contexto::PROSPECCOES_PROSPECCAO => Tabelas::PROSPECCOES]))
                ->encerrarSeVencido(Contexto::PROSPECCOES_PROSPECCAO, $prospeccaoId);
            $dono = $this->dono($prospeccaoId);
        }

        return $dono;
    }

    private function dono(int $id): int
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('checked_out'))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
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
                ->update($db->quoteName(Tabelas::PROSPECCOES))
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
                ->update($db->quoteName(Tabelas::PROSPECCOES))
                ->set($db->quoteName('checked_out') . ' = NULL')
                ->set($db->quoteName('checked_out_time') . ' = NULL')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('checked_out') . ' = :usuario')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
        )->execute();
    }
}
