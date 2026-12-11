<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\ProspeccoesDaDemanda;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As Prospecções pelo serviço público delas (ADR 0005), sem ler as tabelas.
 */
final class ProspeccoesJoomla implements ProspeccoesDaDemanda
{
    public function criar(array $dados): int
    {
        return $this->servico()->criar($dados);
    }

    public function qualificar(int $id, array $resultado): void
    {
        $this->servico()->qualificar($id, $resultado);
    }

    public function status(int $id): ?string
    {
        return $this->servico()->prospeccao($id)['status'] ?? null;
    }

    public function anteriorValida(int $empresaId, int $anteriorId): bool
    {
        foreach ($this->servico()->daRaiz($empresaId) as $prospeccao) {
            if ($prospeccao['id'] === $anteriorId) {
                return $prospeccao['encerrada'];
            }
        }

        return false;
    }

    /**
     * @throws  \RuntimeException  Sem as Prospecções.
     */
    public function servico(): ProspeccoesService
    {
        $servico = Factory::getApplication()->bootComponent('com_prometheus_prospeccoes');

        return $servico instanceof ProspeccoesService ? $servico
            : throw new \RuntimeException('com_prometheus_demandas: as Prospecções não estão instaladas');
    }
}
