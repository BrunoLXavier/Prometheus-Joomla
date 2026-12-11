<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Regras\Administrator\Dominio\Encerramento;
use Prometheus\Component\Regras\Administrator\Dominio\SituacaoDaDispensa;

/**
 * O evento da trilha do encerramento de uma dispensa, à mão ou pela saída da etapa: a situação antes e depois e, à
 * mão, o motivo.
 */
final class Trilha
{
    public static function encerramento(
        string $contexto,
        int $dispensaId,
        Encerramento $encerramento
    ): EventoDeAuditoria {
        $evento = (new EventoDeAuditoria($contexto, $dispensaId, AcaoAuditada::ALTERACAO, $encerramento->usuarioId))
            ->comValores(
                ['situacao' => SituacaoDaDispensa::Ativa->value],
                ['situacao' => SituacaoDaDispensa::Encerrada->value]
            );

        return $encerramento->motivo === null ? $evento : $evento->comMotivo($encerramento->motivo);
    }
}
