<?php

namespace Prometheus\Plugin\System\Ficha\Evento;

/**
 * Componente que acrescenta abas à ficha de outro. O plugin de sistema o inicia e o chama: componente não assina
 * eventos sozinho.
 */
interface OuveAbasDaFicha
{
    /**
     * @param   AbasDaFichaEvent  $event  O pedido; o componente responde com addResult(new AbaDaFicha(...)).
     *
     * @return  void
     */
    public function abasDaFicha(AbasDaFichaEvent $event): void;
}
