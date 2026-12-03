<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Trava da RD-15: a vigência nova de moeda_base com moeda diferente da vigente só vale a partir de hoje, nunca
 * agendada para outro dia, e só enquanto não há valor em dinheiro gravado fora da base nem cotação salva. Os valores
 * de antes ficariam com uma cotação que aponta para a base antiga.
 */
final class TrocaDaMoedaBase
{
    public const PARAMETRO = 'moeda_base';

    /**
     * @param   string  $codigo   Código do parâmetro da vigência nova.
     * @param   ?string $vigente  Moeda base de agora; null se não há.
     * @param   string  $nova     Moeda da vigência nova.
     */
    public static function eTroca(string $codigo, ?string $vigente, string $nova): bool
    {
        return $codigo === self::PARAMETRO && $vigente !== null && $vigente !== $nova;
    }

    /**
     * O dia do início conta no fuso em que o início foi dado, como em Parametro::agendar().
     *
     * @throws  TrocaDaMoedaBaseRecusada  AGENDADA.
     */
    public static function exigirInicioHoje(\DateTimeImmutable $inicio, \DateTimeImmutable $agora): void
    {
        if ($inicio->format('Y-m-d') !== $agora->setTimezone($inicio->getTimezone())->format('Y-m-d')) {
            throw new TrocaDaMoedaBaseRecusada(TrocaDaMoedaBaseRecusada::AGENDADA);
        }
    }

    /**
     * @throws  TrocaDaMoedaBaseRecusada  COM_VALORES.
     */
    public static function exigirSemValores(bool $haValoresGravados): void
    {
        if ($haValoresGravados) {
            throw new TrocaDaMoedaBaseRecusada(TrocaDaMoedaBaseRecusada::COM_VALORES);
        }
    }
}
