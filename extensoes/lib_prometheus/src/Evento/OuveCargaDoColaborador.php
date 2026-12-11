<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente que conta a carga dos colaboradores (RN-34, RN-35, RN-78) para o com_prometheus_colaboradores. O plugin
 * de sistema da ficha o inicia e o chama: componente não assina eventos sozinho.
 */
interface OuveCargaDoColaborador
{
    /**
     * @param   CargaDoColaboradorEvent  $event  A pergunta; o componente responde com addResult(colaborador => tipo
     *                                           => quantos).
     *
     * @return  void
     */
    public function cargaDoColaborador(CargaDoColaboradorEvent $event): void;
}
