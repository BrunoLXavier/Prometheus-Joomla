<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

use Prometheus\Biblioteca\Parametro\FaixasDeDias;
use Prometheus\Biblioteca\Parametro\InteirosPorCodigo;
use Prometheus\Biblioteca\Parametro\NumeroLimitado;

/**
 * Os números da avaliação de temperatura (D-28, RN-70), lidos dos parâmetros com vigência: o mínimo de pontos para
 * Quente, o fator de tempo por faixa de dias desde o registro da prospecção ("60=1.0; 120=0.8; 180=0.6; 0.4") e os
 * pontos de cada resposta ("baixa=0; media=1; alta=2": o código da resposta, o mesmo nos domínios das respostas de
 * cada questão, protegido). Os formatos são os dos tipos limitado, faixas e por_codigo das Regras, que os conferem ao
 * gravar a vigência pelo mesmo leitor da biblioteca; os limites (mínimo até 99.999,999, fator até 9,999, pontos até
 * 99) cabem nas colunas da avaliação.
 */
final class ReguaDaTemperatura
{
    /**
     * @param   string                                     $minimoQuente  Decimal com ponto.
     * @param   list<array{ateDias: ?int, valor: string}>  $faixas        Em ordem; a última sem limite.
     * @param   array<string, int>                         $pontos        Código da resposta => pontos.
     */
    private function __construct(
        public readonly string $minimoQuente,
        private readonly array $faixas,
        private readonly array $pontos
    ) {
    }

    /**
     * @param   array{minimoQuente: string, fatorDeTempo: string, pontosDasRespostas: string}  $parametros
     *
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA: parâmetro fora do formato.
     */
    public static function dosParametros(array $parametros): self
    {
        try {
            return new self(
                NumeroLimitado::doTexto(str_replace(',', '.', $parametros['minimoQuente'])),
                FaixasDeDias::doTexto($parametros['fatorDeTempo']),
                InteirosPorCodigo::doTexto($parametros['pontosDasRespostas'])
            );
        } catch (\DomainException) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);
        }
    }

    /**
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA: resposta sem pontos no parâmetro.
     */
    public function pontos(string $resposta): int
    {
        return $this->pontos[$resposta] ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);
    }

    /**
     * @return  string  O fator da primeira faixa que contém os dias.
     */
    public function fator(int $dias): string
    {
        foreach ($this->faixas as $faixa) {
            if ($faixa['ateDias'] === null || $dias <= $faixa['ateDias']) {
                return $faixa['valor'];
            }
        }

        throw new \LogicException('faixas sem a última');
    }
}
