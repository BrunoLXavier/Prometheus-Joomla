<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Componente que guarda as prospecções e conta as Aceitas de uma raiz do CNPJ. O plugin de sistema da ficha o inicia
 * e o chama: componente não assina eventos sozinho.
 */
interface OuveProspeccoesAceitasDaRaiz
{
    /**
     * @param   ProspeccoesAceitasDaRaizEvent  $event  A pergunta; o componente responde com addResult(quantas).
     *
     * @return  void
     */
    public function prospeccoesAceitasDaRaiz(ProspeccoesAceitasDaRaizEvent $event): void;
}
