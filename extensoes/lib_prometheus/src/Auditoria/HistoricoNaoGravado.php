<?php

namespace Prometheus\Biblioteca\Auditoria;

/**
 * O histórico de status de uma transição não pôde ser gravado (RN-73): quem executa a transição desfaz a mudança de
 * estágio. A mensagem para quem agiu já foi enfileirada por quem lançou.
 */
final class HistoricoNaoGravado extends \RuntimeException
{
}
