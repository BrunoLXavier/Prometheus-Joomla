<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * Opção de uma pergunta (RF-DEM-008, RF-DEM-011): o texto, a sigla opcional (até 12, o selo antes do nome), a ajuda
 * opcional do "?" (até 500) e os pontos que dá a cada dimensão.
 */
final class Opcao
{
    public const SIGLA_MAXIMA = 12;
    public const AJUDA_MAXIMA = 500;

    /**
     * @param   list<Ponto>  $pontos
     *
     * @throws  DemandaRecusada  Sigla ou ajuda longa demais.
     */
    public function __construct(
        public readonly string $texto,
        public readonly array $pontos = [],
        public readonly string $sigla = '',
        public readonly string $ajuda = ''
    ) {
        if (mb_strlen($sigla) > self::SIGLA_MAXIMA || mb_strlen($ajuda) > self::AJUDA_MAXIMA) {
            throw new DemandaRecusada(DemandaRecusada::TEXTO_LONGO);
        }
    }
}
