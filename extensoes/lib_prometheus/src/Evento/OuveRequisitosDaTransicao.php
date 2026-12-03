<?php

namespace Prometheus\Plugin\System\Ficha\Evento;

/**
 * Componente que impõe requisitos às transições de outro. O plugin de sistema o inicia e o chama: componente não
 * assina eventos sozinho.
 */
interface OuveRequisitosDaTransicao
{
    /**
     * @param   RequisitosDaTransicaoEvent  $event  O pedido; o componente responde com
     *                                              addResult(new RequisitoDaTransicao(...)).
     *
     * @return  void
     */
    public function requisitosDaTransicao(RequisitosDaTransicaoEvent $event): void;
}
