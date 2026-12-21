<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;

/**
 * Parâmetro que vale por ano civil, em America/Sao_Paulo (RN-11, decisão 7D): quando nenhuma vigência cobre o 01/01
 * do ano e a do ano anterior terminou em 31/12, a cópia dela vale de 01/01 a 31/12 do ano, com o mesmo valor; a
 * vigência que alguém já agendou para depois do 01/01 corta a cópia no início dela. A cópia nunca sobrescreve nada.
 * Agendada à mão, a vigência também termina no fim do ano em que começa, ou antes da próxima (agendar()). O fim
 * gravado é o primeiro instante em que já não vale (Vigencia): o "até 31/12" é o 01/01 seguinte, à meia-noite.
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
     * O fim que a vigência anterior recebe quando a seguinte, que começava no fim dela, é cancelada (decisão 2B): 31/12
     * do ano em que a anterior terminava, sem passar do fim da cancelada. Se ela já terminava em 31/12, nada muda.
     *
     * @param   Vigencia  $anterior   A vigência que terminava onde a cancelada começava (com fim).
     * @param   Vigencia  $cancelada  A vigência cancelada.
     */
    public static function fimAoCancelar(Vigencia $anterior, Vigencia $cancelada): \DateTimeImmutable
    {
        $fimDoAno = self::fimDoAno(($anterior->fim ?? $cancelada->inicio)->modify('-1 second'));

        return $cancelada->fim === null ? $fimDoAno : min($fimDoAno, $cancelada->fim);
    }

    /**
     * @return  bool  Se a vigência termina em 31/12 de um ano, onde a cópia automática de 01/01 a continua.
     */
    public static function terminaNoFimDoAno(Vigencia $vigencia): bool
    {
        return $vigencia->fim !== null && $vigencia->fim == self::fimDoAno($vigencia->fim->modify('-1 second'));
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

    /**
     * Agenda a vigência nova como Parametro::agendar (mesmas recusas; início hoje vira agora), mas por ano civil: a
     * nova termina em 31/12 do ano em que começa, ou antes da vigência seguinte, se esta começa antes; a que está
     * valendo no início da nova termina onde ela começa, tenha fim ou não. A vigência que começa no mesmo instante
     * continua recusada (sobreposição).
     *
     * @param   Parametro           $parametro  O parâmetro, com as vigências que valem.
     * @param   Vigencia            $nova       Vigência nova, sem fim.
     * @param   \DateTimeImmutable  $hoje       Agora.
     *
     * @throws  \Prometheus\Biblioteca\Parametro\VigenciaRecusada
     */
    public static function agendar(Parametro $parametro, Vigencia $nova, \DateTimeImmutable $hoje): Parametro
    {
        $nova      = (new Parametro($parametro->codigo, []))->agendar($nova, $hoje)->vigencias()[0];
        $fim       = self::fimDoAno($nova->inicio);
        $vigencias = [];

        foreach ($parametro->vigencias() as $vigencia) {
            if ($vigencia->inicio < $nova->inicio && $vigencia->contem($nova->inicio)) {
                $vigencia = $vigencia->encerradaEm($nova->inicio);
            } elseif ($vigencia->inicio > $nova->inicio && $vigencia->inicio < $fim) {
                $fim = $vigencia->inicio;
            }

            $vigencias[] = $vigencia;
        }

        $vigencias[] = new Vigencia($nova->valor, $nova->inicio, $fim, $nova->motivo);

        return new Parametro($parametro->codigo, $vigencias);
    }
}
