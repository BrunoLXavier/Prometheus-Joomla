<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;

/**
 * Parâmetro que vale por ano civil, em America/Sao_Paulo (RN-11, decisão 7D): quando nenhuma vigência cobre o 01/01
 * do ano e a do ano anterior terminou em 31/12, a cópia dela vale de 01/01 a 31/12 do ano, com o mesmo valor; a
 * vigência que alguém já agendou para depois do 01/01 corta a cópia no início dela. A cópia nunca sobrescreve nada.
 * O fim gravado é o primeiro instante em que já não vale (Vigencia): o "até 31/12" é o 01/01 seguinte, à meia-noite.
 */
final class RenovacaoAnual
{
    public const FUSO = 'America/Sao_Paulo';

    /**
     * @return  int  O ano civil do instante, no fuso do Prometheus.
     */
    public static function anoDe(\DateTimeImmutable $instante): int
    {
        return (int) $instante->setTimezone(new \DateTimeZone(self::FUSO))->format('Y');
    }

    /**
     * @return  \DateTimeImmutable  O 01/01 do ano, à meia-noite no fuso do Prometheus, em UTC.
     */
    public static function inicioDoAno(int $ano): \DateTimeImmutable
    {
        return (new \DateTimeImmutable(\sprintf('%04d-01-01 00:00:00', $ano), new \DateTimeZone(self::FUSO)))
            ->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * @return  \DateTimeImmutable  O fim da vigência que vai até 31/12 do ano do instante (o 01/01 seguinte).
     */
    public static function fimDoAno(\DateTimeImmutable $instante): \DateTimeImmutable
    {
        return self::inicioDoAno(self::anoDe($instante) + 1);
    }

    /**
     * @param   Parametro           $parametro  O parâmetro, com as vigências que valem (as canceladas fora).
     * @param   \DateTimeImmutable  $hoje       Agora.
     * @param   string              $motivo     O motivo da cópia (já com o ano anterior).
     *
     * @return  Vigencia|null  A cópia que falta para o ano de hoje; null se o 01/01 está coberto ou se nenhuma
     *                         vigência terminou em 31/12 do ano anterior.
     */
    public static function copia(Parametro $parametro, \DateTimeImmutable $hoje, string $motivo): ?Vigencia
    {
        $inicio   = self::inicioDoAno(self::anoDe($hoje));
        $fim      = self::inicioDoAno(self::anoDe($hoje) + 1);
        $anterior = null;

        foreach ($parametro->vigencias() as $vigencia) {
            if ($vigencia->contem($inicio)) {
                return null;
            }

            if ($vigencia->fim == $inicio) {
                $anterior = $vigencia;
            } elseif ($vigencia->inicio > $inicio && $vigencia->inicio < $fim) {
                $fim = $vigencia->inicio;
            }
        }

        return $anterior === null ? null : new Vigencia($anterior->valor, $inicio, $fim, $motivo);
    }
}
