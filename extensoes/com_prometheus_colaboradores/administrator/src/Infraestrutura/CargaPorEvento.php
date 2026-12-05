<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Prometheus\Biblioteca\Evento\CargaDoColaboradorEvent;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CargaDoColaborador;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A carga perguntada pelo evento onPrometheusCargaDoColaborador a quem guarda as prospecções e os projetos (acima dos
 * Cadastros, ADR 0005). Até a entrega 3 ninguém responde, e a carga fica sem dado; se um ouvinte lança exceção,
 * toda a carga pedida fica sem dado (null), e a tela segue.
 */
final class CargaPorEvento implements CargaDoColaborador
{
    public function cargas(array $ids): array
    {
        $evento = new CargaDoColaboradorEvent($ids);

        try {
            Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

            return $evento->cargas();
        } catch (\Throwable $erro) {
            // Um ouvinte que falha não derruba a tela: a carga fica sem dado, e o erro vai para o log.
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add(CargaDoColaboradorEvent::NOME . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');

            return (new CargaDoColaboradorEvent($ids))->cargas();
        }
    }
}
