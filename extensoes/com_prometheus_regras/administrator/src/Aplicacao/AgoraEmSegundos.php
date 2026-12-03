<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Relogio\Relogio;

/**
 * Agora sem a fração de segundo: o banco grava o início da vigência em segundos, e o instante gravado tem de ser o
 * mesmo que o caso de uso comparou.
 */
final class AgoraEmSegundos
{
    public static function de(Relogio $relogio): \DateTimeImmutable
    {
        $agora = $relogio->agora();

        return $agora->setTime((int) $agora->format('H'), (int) $agora->format('i'), (int) $agora->format('s'));
    }
}
