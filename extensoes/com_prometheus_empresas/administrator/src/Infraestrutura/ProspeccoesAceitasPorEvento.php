<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\ProspeccoesAceitasDaRaizEvent;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ProspeccoesAceitasDaRaiz;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As prospecções Aceitas da raiz (RN-25), perguntadas por evento a quem as guarda, que está acima das Empresas. Sem
 * resposta (o componente das prospecções desligado), a empresa nova conta só os contratos anteriores.
 */
final class ProspeccoesAceitasPorEvento implements ProspeccoesAceitasDaRaiz
{
    public function desde(string $raiz, \DateTimeImmutable $inicio): int
    {
        $evento = new ProspeccoesAceitasDaRaizEvent($raiz, $inicio);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->quantas();
    }
}
