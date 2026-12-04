<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ProspeccoesAceitasDaRaiz;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As prospecções Aceitas da raiz (RN-25) só existem a partir da entrega 3, que troca este adaptador por um que
 * pergunta às prospecções por evento. Até lá, a empresa nova conta só os contratos anteriores.
 */
final class SemProspeccoesAceitas implements ProspeccoesAceitasDaRaiz
{
    public function desde(string $raiz, \DateTimeImmutable $inicio): int
    {
        return 0;
    }
}
