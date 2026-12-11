<?php

namespace Prometheus\Component\Auditoria\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta\HistoricoDeStatus;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Grava em #__prometheus_auditoria_status_historico, com a hora do relógio em UTC, e lê o de um registro. Só insere:
 * nenhuma tela nem classe edita ou apaga o histórico (RN-73).
 */
final class HistoricoDeStatusJoomla implements HistoricoDeStatus
{
    public const TABELA = '#__prometheus_auditoria_status_historico';

    private const COLUNAS = [
        'contexto', 'registro_id', 'transicao_id', 'de_estagio_id', 'para_estagio_id', 'usuario_id', 'criado',
    ];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Relogio $relogio
    ) {
    }

    public function registrar(MudancaDeStatus $mudanca): void
    {
        $db        = $this->db;
        $contexto  = $mudanca->contexto;
        $registro  = $mudanca->registroId;
        $transicao = $mudanca->transicaoId;
        $de        = $mudanca->deEstagio();
        $para      = $mudanca->paraEstagio();
        $usuario   = $mudanca->usuarioId;
        $criado    = $this->relogio->agora()->format('Y-m-d H:i:s');

        $db->setQuery(
            $db->createQuery()
                ->insert($db->quoteName(self::TABELA))
                ->columns($db->quoteName(self::COLUNAS))
                ->values(':contexto, :registro, :transicao, :de, :para, :usuario, :criado')
                ->bind(':contexto', $contexto)
                ->bind(':registro', $registro, ParameterType::INTEGER)
                ->bind(':transicao', $transicao, ParameterType::INTEGER)
                ->bind(':de', $de, $de === null ? ParameterType::NULL : ParameterType::INTEGER)
                ->bind(':para', $para, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
                ->bind(':criado', $criado)
        )->execute();
    }

    /**
     * @return  list<array{de: int|null, para: int, usuario: int, criado: string}>
     */
    public function doRegistro(string $contexto, int $registroId): array
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['de_estagio_id', 'para_estagio_id', 'usuario_id', 'criado']))
                ->from($db->quoteName(self::TABELA))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :registro')
                ->bind(':contexto', $contexto)
                ->bind(':registro', $registroId, ParameterType::INTEGER)
                ->order($db->quoteName(['criado', 'id']))
        )->loadObjectList();

        return array_map(fn (object $l): array => [
            'de'      => $l->de_estagio_id === null ? null : (int) $l->de_estagio_id,
            'para'    => (int) $l->para_estagio_id,
            'usuario' => (int) $l->usuario_id,
            'criado'  => (string) $l->criado,
        ], $linhas);
    }
}
