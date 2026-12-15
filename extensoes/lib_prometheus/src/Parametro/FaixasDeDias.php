<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Valor de parâmetro em faixas de dias (tipo faixas do com_prometheus_regras): "60=1.0; 120=0.8; 180=0.6; 0.4" quer
 * dizer até 60 dias, 1,0; até 120, 0,8; até 180, 0,6; acima, 0,4 (a última parte, sem limite). Os dias crescem; o
 * número de cada faixa (o fator) vai de 0 a 9,999: uma casa inteira e até três decimais, com ponto ou vírgula. O
 * mesmo formato vale para a conferência ao gravar a vigência e para quem lê o parâmetro.
 */
final class FaixasDeDias
{
    private const NUMERO = '/^\d(?:\.\d{1,3})?$/';

    private const DIAS = '/^\d{1,5}$/';

    /**
     * @return  list<array{ateDias: ?int, valor: string}>  Em ordem; a última sem limite. O número, com ponto.
     *
     * @throws  \DomainException  Fora do formato.
     */
    public static function doTexto(string $texto): array
    {
        $partes = array_map('trim', explode(';', trim($texto, " \t;")));
        $faixas = [];
        $limite = 0;

        foreach ($partes as $i => $parte) {
            $ultima = $i === \count($partes) - 1;
            $pedaco = array_map('trim', explode('=', $parte));

            if (\count($pedaco) !== ($ultima ? 1 : 2)) {
                throw new \DomainException('faixas');
            }

            $ateDias  = $ultima ? null : self::dias($pedaco[0], $limite);
            $limite   = $ateDias ?? $limite;
            $faixas[] = ['ateDias' => $ateDias, 'valor' => self::numero((string) end($pedaco))];
        }

        return $faixas;
    }

    private static function numero(string $valor): string
    {
        $valor = str_replace(',', '.', $valor);

        return preg_match(self::NUMERO, $valor) ? $valor : throw new \DomainException('faixas');
    }

    private static function dias(string $valor, int $anterior): int
    {
        return preg_match(self::DIAS, $valor) && (int) $valor > $anterior ? (int) $valor
            : throw new \DomainException('faixas');
    }
}
