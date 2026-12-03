<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Situação de um registro de negócio: ninguém apaga, só inativa (RD-10). Gravada na coluna situacao de cada tabela.
 */
enum Situacao: string
{
    case Ativo   = 'ativo';
    case Inativo = 'inativo';
}
