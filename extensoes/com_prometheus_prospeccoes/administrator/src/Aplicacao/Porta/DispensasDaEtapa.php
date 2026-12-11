<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * As dispensas de requisito da prospecção, que se encerram quando ela sai da etapa (decisão da rodada, Regras).
 */
interface DispensasDaEtapa
{
    public function encerrar(int $prospeccaoId): void;
}
