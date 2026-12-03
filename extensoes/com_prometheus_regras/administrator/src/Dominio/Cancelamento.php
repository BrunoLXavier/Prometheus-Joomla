<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;

/**
 * Cancelar uma vigência agendada (especificação da entrega 1, Regras): só a que ainda não começou; a que já valeu fica,
 * porque o valor de um instante passado não muda (RD-07). A vigência anterior, que terminava onde a cancelada começava,
 * passa a terminar onde a cancelada terminaria.
 */
final class Cancelamento
{
    /**
     * @param   Parametro           $parametro  Parâmetro com as vigências gravadas.
     * @param   \DateTimeImmutable  $inicio     Início da vigência a cancelar.
     * @param   \DateTimeImmutable  $agora      Agora.
     *
     * @return  Parametro  O parâmetro sem a vigência cancelada.
     *
     * @throws  CancelamentoRecusado
     */
    public static function aplicar(
        Parametro $parametro,
        \DateTimeImmutable $inicio,
        \DateTimeImmutable $agora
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
                ? new Vigencia($v->valor, $v->inicio, $cancelada->fim, $v->motivo)
                : $v,
            $restantes
        );

        return new Parametro($parametro->codigo, $ajustadas);
    }
}
