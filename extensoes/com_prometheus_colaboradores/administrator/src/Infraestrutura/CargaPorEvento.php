<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\CargaDoColaboradorEvent;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CargaDoColaborador;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A carga perguntada pelo evento onPrometheusCargaDoColaborador a quem guarda as prospecções e os projetos (acima dos
 * Cadastros, ADR 0005). Até a entrega 3 ninguém responde, e a carga fica sem dado.
 */
final class CargaPorEvento implements CargaDoColaborador
{
    public function cargas(array $ids): array
    {
        $evento = new CargaDoColaboradorEvent($ids);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->cargas();
    }
}
