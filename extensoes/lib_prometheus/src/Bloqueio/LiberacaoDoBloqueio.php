<?php

namespace Prometheus\Biblioteca\Bloqueio;

/**
 * Porta que tira a posse de um registro (o check-out e o sinal de vida dela).
 */
interface LiberacaoDoBloqueio
{
    /**
     * @param   string  $contexto  com_prometheus_<capacidade>.<entidade>.
     * @param   int     $id        Registro.
     * @param   int     $deQuem    Quem tinha a posse: se ela já passou a outra pessoa, nada muda.
     *
     * @return  bool  Se tirou a posse.
     */
    public function liberar(string $contexto, int $id, int $deQuem): bool;
}
