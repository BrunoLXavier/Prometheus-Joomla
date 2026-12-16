<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\Moeda;

/**
 * O Valor da prospecção (RN-76, RF-PRO-009, decisão 2A): calculado a cada leitura, nunca digitado nem gravado. Até a
 * proposta, é o ponto médio da faixa da estimativa rápida, (mínima + máxima) ÷ 2, com as duas convertidas na moeda
 * base pela cotação gravada (RD-18), em decimal, arredondado nas casas da moeda base (metade para longe do zero).
 * Sem as duas faixas, ou sem a cotação de uma delas, fica "a calcular" (null) e não conta nas somas.
 */
final class ValorDaProspeccao
{
    /** A origem do Valor até a entrega 5: o ponto médio da faixa. */
    public const PONTO_MEDIO = 'ponto_medio';

    /** O Valor na moeda base, com as casas dela; null: a calcular. */
    public readonly ?string $valor;

    /** As faixas convertidas na moeda base (4 casas); null sem a faixa ou sem a cotação. */
    public readonly ?string $minima;

    public readonly ?string $maxima;

    public readonly string $origem;

    public function __construct(EstimativaRapida $estimativa, public readonly Moeda $base)
    {
        $this->minima = self::naBase($estimativa->minima, $base);
        $this->maxima = self::naBase($estimativa->maxima, $base);
        $this->origem = self::PONTO_MEDIO;
        $this->valor  = $this->minima === null || $this->maxima === null ? null
            : self::arredondar(bcdiv(bcadd($this->minima, $this->maxima, 4), '2', 8), $base->casas);
    }

    public function calculado(): bool
    {
        return $this->valor !== null;
    }

    /**
     * Se a faixa máxima ficou abaixo da mínima, comparadas na moeda base.
     */
    public function faixaInvertida(): bool
    {
        return $this->minima !== null && $this->maxima !== null && bccomp($this->maxima, $this->minima, 4) < 0;
    }

    /**
     * Se o Valor fica abaixo do limite (decimal na moeda base); a calcular, ou sem limite, não fica.
     */
    public function abaixoDe(?string $limite): bool
    {
        return $this->valor !== null && $limite !== null && bccomp($this->valor, $limite, 4) < 0;
    }

    private static function naBase(?Dinheiro $faixa, Moeda $base): ?string
    {
        try {
            return $faixa?->convertido($base)->valor();
        } catch (\DomainException | \InvalidArgumentException) {
            return null;
        }
    }

    /**
     * bcadd() corta as casas além da escala; somar meia unidade da última casa, com o sinal, antes arredonda.
     */
    private static function arredondar(string $valor, int $casas): string
    {
        $meia  = $casas > 0 ? '0.' . str_repeat('0', $casas) . '5' : '0.5';
        $sinal = str_starts_with($valor, '-') ? '-' : '';

        return bcadd(bcadd($valor, $sinal . $meia, 8), '0', $casas);
    }
}
