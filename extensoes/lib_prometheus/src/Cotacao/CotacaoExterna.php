<?php

namespace Prometheus\Biblioteca\Cotacao;

use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Moeda;

/**
 * Porta da cotação de venda de uma fonte externa (RD-16, RD-17). O sistema funciona com ela desligada: a cotação
 * continua digitável.
 */
interface CotacaoExterna
{
    /**
     * @param   Moeda               $moeda  Moeda cotada.
     * @param   \DateTimeImmutable  $data   Dia pedido: vale o último boletim de fechamento até ele.
     *
     * @return  Cotacao|null  Null se a fonte não tem boletim para a moeda até a data.
     *
     * @throws  CotacaoExternaFalhou  A fonte não respondeu ou respondeu o que não se entende.
     */
    public function venda(Moeda $moeda, \DateTimeImmutable $data): ?Cotacao;
}
