<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Unidade de um parâmetro de tempo (RD-07, decisão 8A), que a tela mostra junto do valor, no plural do idioma. Vem da
 * semente de quem semeia o parâmetro; o valor que se digita e o que se grava continuam só o número. Valores do código,
 * como o tipo: o plural depende deles, e não é campo de seleção da tela.
 */
enum UnidadeDoParametro: string
{
    case Minutos = 'minutos';
    case Horas   = 'horas';
    case Dias    = 'dias';
    case Meses   = 'meses';
    case Anos    = 'anos';
}
