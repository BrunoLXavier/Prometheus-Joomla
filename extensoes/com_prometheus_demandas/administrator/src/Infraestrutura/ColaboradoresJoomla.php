<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\ColaboradoresDaDemanda;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os Colaboradores pelo serviço público deles (ADR 0005), sem ler as tabelas.
 */
final class ColaboradoresJoomla implements ColaboradoresDaDemanda
{
    public function ativoDoUsuario(int $usuarioId): int
    {
        $id = $this->servico()->doUsuario($usuarioId);

        return $id > 0 && ($this->servico()->colaborador($id)['situacao'] ?? '') === 'ativo' ? $id : 0;
    }

    public function aptoAConduzir(int $colaboradorId): bool
    {
        $colaborador = $colaboradorId > 0 ? $this->servico()->colaborador($colaboradorId) : null;

        return $colaborador !== null && $colaborador['situacao'] === 'ativo' && $colaborador['aptoConduzir'];
    }

    /**
     * @throws  \RuntimeException  Sem os Colaboradores.
     */
    private function servico(): ColaboradoresService
    {
        $servico = Factory::getApplication()->bootComponent('com_prometheus_colaboradores');

        return $servico instanceof ColaboradoresService ? $servico
            : throw new \RuntimeException('com_prometheus_demandas: os Colaboradores não estão instalados');
    }
}
