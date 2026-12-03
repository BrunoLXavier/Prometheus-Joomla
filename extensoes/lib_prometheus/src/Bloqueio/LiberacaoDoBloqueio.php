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
     * @param   Posse   $comoLida  A posse como quem decide a leu: se ela mudou desde então (passou a outra pessoa, foi
     *                             pega de novo ou recebeu sinal de vida), nada muda.
     *
     * @return  bool  Se tirou a posse.
     */
    public function liberar(string $contexto, int $id, Posse $comoLida): bool;
}
