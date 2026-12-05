<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que impede a exclusão definitiva de um colaborador (RD-14, RF-BAS-002): o que os outros componentes respondem pelo
 * evento onPrometheusDependenciasDoRegistro (prospecções, delegações e projetos que o citam, a partir da entrega 3).
 * O perfil e as posições nas filas são do próprio colaborador e saem com ele.
 */
final class VerificadorDeDependenciasDoColaborador implements VerificadorDeDependencias
{
    public function dependencias(int $id): array
    {
        $evento = new DependenciasDoRegistroEvent(Contexto::COLABORADORES_COLABORADOR, $id);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->dependencias();
    }
}
