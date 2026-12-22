<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente dono de fichas com a aba Histórico. O plugin de sistema da ficha o inicia e o chama: componente não assina
 * eventos sozinho.
 */
interface OuveLeituraDoRegistro
{
    /**
     * @param   LeituraDoRegistroEvent  $event  O pedido; só o dono do contexto responde, com addResult(bool).
     *
     * @return  void
     */
    public function leituraDoRegistro(LeituraDoRegistroEvent $event): void;
}
