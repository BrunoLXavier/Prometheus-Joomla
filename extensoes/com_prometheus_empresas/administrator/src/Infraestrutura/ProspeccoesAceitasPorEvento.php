<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Prometheus\Biblioteca\Evento\ProspeccoesAceitasDaRaizEvent;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ProspeccoesAceitasDaRaiz;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As prospecções Aceitas da raiz (RN-25), perguntadas por evento a quem as guarda, que está acima das Empresas. Sem
 * resposta (o componente das prospecções desligado, ou um ouvinte que lança exceção, que vai para o log), a empresa
 * nova conta só os contratos anteriores.
 */
final class ProspeccoesAceitasPorEvento implements ProspeccoesAceitasDaRaiz
{
    public function desde(string $raiz, \DateTimeImmutable $inicio): int
    {
        $evento = new ProspeccoesAceitasDaRaizEvent($raiz, $inicio);

        try {
            Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

            return $evento->quantas();
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add(ProspeccoesAceitasDaRaizEvent::NOME . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');

            return 0;
        }
    }
}
