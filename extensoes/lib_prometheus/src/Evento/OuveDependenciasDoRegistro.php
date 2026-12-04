<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente cujos registros citam registros de outro (o contato cita a empresa). O plugin de sistema da ficha o
 * inicia e o chama: componente não assina eventos sozinho.
 */
interface OuveDependenciasDoRegistro
{
    /**
     * @param   DependenciasDoRegistroEvent  $event  O pedido; o componente responde com
     *                                               addResult(new Dependencia(...)) para cada tipo de registro seu que
     *                                               cita o do pedido, com o link para quem pode vê-los.
     *
     * @return  void
     */
    public function dependenciasDoRegistro(DependenciasDoRegistroEvent $event): void;
}
