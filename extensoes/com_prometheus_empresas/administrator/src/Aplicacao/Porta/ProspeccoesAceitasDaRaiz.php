<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao\Porta;

/**
 * Porta das prospecções Aceitas de uma raiz do CNPJ, que contam para a empresa nova (RN-25). Até a entrega 3, que traz
 * as prospecções e responde por evento, o adaptador devolve zero.
 */
interface ProspeccoesAceitasDaRaiz
{
    /**
     * @param   string              $raiz    8 posições.
     * @param   \DateTimeImmutable  $inicio  Primeiro dia do período.
     */
    public function desde(string $raiz, \DateTimeImmutable $inicio): int;
}
