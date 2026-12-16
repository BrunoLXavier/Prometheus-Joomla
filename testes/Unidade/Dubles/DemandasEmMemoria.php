<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Demandas\Administrator\Aplicacao\NovaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RepositorioDeDemandas;

/**
 * Dublê das demandas gravadas (RF-DEM-001). Desfaz-se com a transação em memória.
 */
final class DemandasEmMemoria implements RepositorioDeDemandas, ParticipaDaTransacao
{
    /** @var array<int, NovaDemanda> */
    public array $demandas = [];

    public function criar(NovaDemanda $demanda, int $usuarioId, \DateTimeImmutable $quando): int
    {
        $id                  = \count($this->demandas) + 1;
        $this->demandas[$id] = $demanda;

        return $id;
    }

    public function estado(): array
    {
        return ['demandas' => $this->demandas];
    }

    public function restaurar(array $estado): void
    {
        $this->demandas = $estado['demandas'];
    }
}
