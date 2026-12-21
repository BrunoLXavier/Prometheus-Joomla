<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;

/**
 * Cancelar uma vigência agendada (especificação da entrega 1, Regras): só a que ainda não começou; a que já valeu fica,
 * porque o valor de um instante passado não muda (RD-07). A vigência anterior, que terminava onde a cancelada começava,
 * passa a terminar onde a cancelada terminaria; no parâmetro que vale por ano civil, só até 31/12 do ano em que ela
 * terminava (RN-11, decisão 2B), e a cópia automática de 01/01 cobre o ano seguinte (RenovacaoAnual::fimAoCancelar).
 */
final class Cancelamento
{
    /**
     * @param   Parametro           $parametro  Parâmetro com as vigências gravadas.
     * @param   \DateTimeImmutable  $inicio     Início da vigência a cancelar.
     * @param   \DateTimeImmutable  $agora      Agora.
     * @param   bool                $anual      Se o parâmetro vale por ano civil (marca de renovação anual).
     *
     * @return  Parametro  O parâmetro sem a vigência cancelada.
     *
     * @throws  CancelamentoRecusado
     */
    public static function aplicar(
        Parametro $parametro,
        \DateTimeImmutable $inicio,
        \DateTimeImmutable $agora,
        bool $anual = false
    ): Parametro {
        $cancelada = null;
        $restantes = [];

        foreach ($parametro->vigencias() as $vigencia) {
            if ($vigencia->inicio == $inicio) {
                $cancelada = $vigencia;
            } else {
                $restantes[] = $vigencia;
            }
        }

        if ($cancelada === null) {
            throw new CancelamentoRecusado(CancelamentoRecusado::INEXISTENTE);
        }

        if ($cancelada->inicio <= $agora) {
            throw new CancelamentoRecusado(CancelamentoRecusado::JA_COMECOU);
        }

        $ajustadas = array_map(
            fn (Vigencia $v): Vigencia => $v->fim == $cancelada->inicio
                ? new Vigencia(
                    $v->valor,
                    $v->inicio,
                    $anual ? RenovacaoAnual::fimAoCancelar($v, $cancelada) : $cancelada->fim,
                    $v->motivo
                )
                : $v,
            $restantes
        );

        return new Parametro($parametro->codigo, $ajustadas);
    }
}
