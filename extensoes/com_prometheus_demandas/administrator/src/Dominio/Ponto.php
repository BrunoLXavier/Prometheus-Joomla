<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * Pontos que uma opção dá a um resultado de uma dimensão (RF-DEM-008): o resultado é o código do valor do domínio da
 * dimensão (resultado_aderencia, area ou natureza_servico), e os pontos vão de 0 a 999.
 */
final class Ponto
{
    public const ADERENCIA = 'aderencia';
    public const AREA      = 'area';
    public const NATUREZA  = 'natureza';

    /** Dimensão => domínio de onde vêm os resultados (RD-19). */
    public const DOMINIOS = [
        self::ADERENCIA => 'resultado_aderencia',
        self::AREA      => 'area',
        self::NATUREZA  => 'natureza_servico',
    ];

    public const MAXIMO = 999;

    /**
     * @throws  DemandaRecusada  Dimensão fora das três, resultado vazio ou pontos fora de 0 a 999.
     */
    public function __construct(
        public readonly string $dimensao,
        public readonly string $resultado,
        public readonly int $pontos
    ) {
        if (!isset(self::DOMINIOS[$dimensao]) || trim($resultado) === '') {
            throw new DemandaRecusada(DemandaRecusada::RESULTADO_DESCONHECIDO);
        }

        if ($pontos < 0 || $pontos > self::MAXIMO) {
            throw new DemandaRecusada(DemandaRecusada::PONTOS_INVALIDOS);
        }
    }
}
