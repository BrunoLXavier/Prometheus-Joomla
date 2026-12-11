<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * Os números da avaliação de temperatura (D-28, RN-70), lidos dos parâmetros com vigência: o mínimo de pontos para
 * Quente e o fator de tempo por faixa de dias desde o registro da prospecção. As faixas se escrevem "60=1.0;
 * 120=0.8; 180=0.6; 0.4": até 60 dias, fator 1,0; até 120, 0,8; até 180, 0,6; acima, 0,4 (a última, sem limite). O
 * decimal aceita ponto ou vírgula.
 */
final class ReguaDaTemperatura
{
    private const DECIMAL = '/^\d{1,3}(?:\.\d{1,3})?$/';

    /**
     * @param   string                                   $minimoQuente  Decimal com ponto.
     * @param   list<array{ateDias: ?int, fator: string}>  $faixas        Em ordem; a última sem limite.
     */
    private function __construct(public readonly string $minimoQuente, public readonly array $faixas)
    {
    }

    /**
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA: parâmetro fora do formato.
     */
    public static function dosParametros(string $minimoQuente, string $fatorDeTempo): self
    {
        $minimo = self::decimal($minimoQuente);
        $partes = array_map('trim', explode(';', trim($fatorDeTempo, " \t;")));
        $faixas = [];
        $limite = 0;

        foreach ($partes as $i => $parte) {
            $ultima = $i === \count($partes) - 1;
            $pedaco = explode('=', $parte);

            if (\count($pedaco) !== ($ultima ? 1 : 2)) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);
            }

            $ateDias = $ultima ? null : self::dias($pedaco[0], $limite);
            $limite  = $ateDias ?? $limite;
            $faixas[] = ['ateDias' => $ateDias, 'fator' => self::decimal((string) end($pedaco))];
        }

        return new self($minimo, $faixas);
    }

    /**
     * @return  string  O fator da primeira faixa que contém os dias.
     */
    public function fator(int $dias): string
    {
        foreach ($this->faixas as $faixa) {
            if ($faixa['ateDias'] === null || $dias <= $faixa['ateDias']) {
                return $faixa['fator'];
            }
        }

        throw new \LogicException('faixas sem a última');
    }

    /**
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA.
     */
    private static function decimal(string $valor): string
    {
        $valor = str_replace(',', '.', trim($valor));

        return preg_match(self::DECIMAL, $valor) ? $valor
            : throw new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);
    }

    /**
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA: não é inteiro ou não cresce.
     */
    private static function dias(string $valor, int $anterior): int
    {
        $valor = trim($valor);

        return preg_match('/^\d{1,5}$/', $valor) && (int) $valor > $anterior ? (int) $valor
            : throw new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);
    }
}
