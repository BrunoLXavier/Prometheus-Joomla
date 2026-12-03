<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Pergunta aos componentes, pelo evento onPrometheusUsoDoValor, quem guarda o código de um valor ou de uma moeda:
 * quem está abaixo não lê a tabela de quem está acima (ADR 0005).
 */
final class PerguntaDeUso
{
    /**
     * @return  list<Dependencia>
     */
    public static function usos(string $dominio, string $codigo): array
    {
        $evento = new UsoDoValorEvent($dominio, $codigo);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->usos();
    }
}
