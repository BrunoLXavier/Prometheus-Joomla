<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * Pergunta do questionário (RF-DEM-008): o enunciado, a ajuda opcional do "?" (até 500), o papel opcional (código do
 * domínio papel_da_pergunta, um por versão) e as opções, na ordem.
 */
final class Pergunta
{
    /**
     * @param   list<Opcao>  $opcoes
     *
     * @throws  DemandaRecusada  Ajuda longa demais.
     */
    public function __construct(
        public readonly string $enunciado,
        public readonly array $opcoes,
        public readonly string $ajuda = '',
        public readonly string $papel = ''
    ) {
        if (mb_strlen($ajuda) > Opcao::AJUDA_MAXIMA) {
            throw new DemandaRecusada(DemandaRecusada::TEXTO_LONGO);
        }
    }
}
