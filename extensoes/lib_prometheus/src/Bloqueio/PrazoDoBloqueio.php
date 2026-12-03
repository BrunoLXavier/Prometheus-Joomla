<?php

namespace Prometheus\Biblioteca\Bloqueio;

/**
 * Até quando uma posse vale sem sinal de vida (RF-BAS-005): o parâmetro bloqueio.expira_minutos lido agora. A posse
 * vence quando o mais recente entre a abertura e o último sinal ficou mais de $minutos para trás. Sem nenhuma das
 * duas datas não se sabe a idade da posse, e ela não vence.
 */
final class PrazoDoBloqueio
{
    /**
     * @param   int                 $minutos  Minutos sem sinal de vida até a posse vencer.
     * @param   \DateTimeImmutable  $agora    Instante da conferência, em UTC.
     */
    public function __construct(public readonly int $minutos, public readonly \DateTimeImmutable $agora)
    {
        if ($minutos <= 0) {
            throw new \InvalidArgumentException('minutos');
        }
    }

    public function venceu(Posse $posse): bool
    {
        $referencia = $posse->desde;

        if ($posse->ultimoSinal !== null && ($referencia === null || $posse->ultimoSinal > $referencia)) {
            $referencia = $posse->ultimoSinal;
        }

        return $referencia !== null && $referencia->modify('+' . $this->minutos . ' minutes') < $this->agora;
    }
}
