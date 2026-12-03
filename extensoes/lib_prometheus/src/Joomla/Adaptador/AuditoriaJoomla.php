<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Joomla\Config\CamposDoFormulario;
use Prometheus\Biblioteca\Relogio\Relogio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Grava o evento em #__prometheus_auditoria_evento, que o com_prometheus_auditoria cria (tarefa 1.7) com estas colunas:
 * contexto, registro_id, acao, usuario_id, antes e depois (JSON), motivo e criado (DATETIME em UTC). Só insere: a
 * trilha não se edita nem se apaga (RD-05). Os campos marcados sensivel="rn51" no formulário do contexto entram
 * mascarados, venha o evento de onde vier (RN-51).
 */
final class AuditoriaJoomla implements Auditoria
{
    public const TABELA = '#__prometheus_auditoria_evento';

    private const COLUNAS = ['contexto', 'registro_id', 'acao', 'usuario_id', 'antes', 'depois', 'motivo', 'criado'];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Relogio $relogio
    ) {
    }

    public function registrar(EventoDeAuditoria $e): void
    {
        $e        = $e->mascarado(CamposDoFormulario::sensiveis($e->contexto));
        $db       = $this->db;
        $contexto = $e->contexto;
        $registro = $e->registroId;
        $acao     = $e->acao;
        $usuario  = $e->usuarioId;
        $antes    = json_encode($e->antes(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $depois   = json_encode($e->depois(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $motivo   = $e->motivo();
        $criado   = $this->relogio->agora()->format('Y-m-d H:i:s');

        $query = $db->createQuery()
            ->insert($db->quoteName(self::TABELA))
            ->columns($db->quoteName(self::COLUNAS))
            ->values(':contexto, :registro, :acao, :usuario, :antes, :depois, :motivo, :criado')
            ->bind(':contexto', $contexto)
            ->bind(':registro', $registro, ParameterType::INTEGER)
            ->bind(':acao', $acao)
            ->bind(':usuario', $usuario, ParameterType::INTEGER)
            ->bind(':antes', $antes)
            ->bind(':depois', $depois)
            ->bind(':motivo', $motivo, $motivo === null ? ParameterType::NULL : ParameterType::STRING)
            ->bind(':criado', $criado);

        $db->setQuery($query)->execute();
    }
}
