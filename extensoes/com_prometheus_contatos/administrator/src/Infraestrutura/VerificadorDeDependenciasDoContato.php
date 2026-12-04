<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que impede a exclusão definitiva de um contato (RD-14, RF-BAS-002): o que os outros componentes respondem pelo
 * evento onPrometheusDependenciasDoRegistro (as prospecções que o citam, a partir da entrega 3). As ligações com
 * empresas são do próprio contato e saem com ele.
 */
final class VerificadorDeDependenciasDoContato implements VerificadorDeDependencias
{
    public function dependencias(int $id): array
    {
        $evento = new DependenciasDoRegistroEvent(Contexto::CONTATOS_CONTATO, $id);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->dependencias();
    }
}
