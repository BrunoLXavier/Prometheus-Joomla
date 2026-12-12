<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente que age quando o questionário de qualificação grava a área de uma prospecção (o redirecionamento da
 * condução, RF-DEL-009). O plugin de sistema da ficha o inicia e o chama: componente não assina eventos sozinho.
 */
interface OuveQualificacaoGravada
{
    /**
     * @param   QualificacaoGravadaEvent  $event  O aviso.
     *
     * @return  void
     */
    public function qualificacaoGravada(QualificacaoGravadaEvent $event): void;
}
