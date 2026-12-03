<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente que guarda valores em dinheiro. O plugin de sistema da ficha o inicia e o chama: componente não assina
 * eventos sozinho.
 */
interface OuveDinheiroEmOutraMoeda
{
    /**
     * @param   DinheiroEmOutraMoedaEvent  $event  A pergunta; o componente responde com addResult(new Dependencia(...))
     *                                             para cada tipo de registro com valor fora da moeda base.
     *
     * @return  void
     */
    public function dinheiroEmOutraMoeda(DinheiroEmOutraMoedaEvent $event): void;
}
