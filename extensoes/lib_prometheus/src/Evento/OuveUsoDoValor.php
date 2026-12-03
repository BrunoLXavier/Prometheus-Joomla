<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente que guarda códigos de valores de domínio ou de moedas. O plugin de sistema da ficha o inicia e o chama:
 * componente não assina eventos sozinho.
 */
interface OuveUsoDoValor
{
    /**
     * @param   UsoDoValorEvent  $event  O pedido; o componente responde com addResult(new Dependencia(...)) para cada
     *                                   tipo de registro que usa o valor, com o link para quem pode vê-los.
     *
     * @return  void
     */
    public function usoDoValor(UsoDoValorEvent $event): void;
}
