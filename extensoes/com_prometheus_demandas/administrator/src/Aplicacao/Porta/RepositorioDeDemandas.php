<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao\Porta;

use Prometheus\Component\Demandas\Administrator\Aplicacao\NovaDemanda;

interface RepositorioDeDemandas
{
    /**
     * @return  int  O id da demanda.
     */
    public function criar(NovaDemanda $demanda, int $usuarioId, \DateTimeImmutable $quando): int;
}
