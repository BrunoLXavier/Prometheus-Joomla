<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente que age quando registros de outro mudam de status ou de campo acompanhado (a Delegação fecha a pendente
 * e a sugestão da prospecção encerrada ou de área trocada). O plugin de sistema da ficha o inicia e o chama.
 */
interface OuveRegistroMudou
{
    /**
     * @param   RegistroMudouEvent  $event  O aviso.
     *
     * @return  void
     */
    public function registroMudou(RegistroMudouEvent $event): void;
}
