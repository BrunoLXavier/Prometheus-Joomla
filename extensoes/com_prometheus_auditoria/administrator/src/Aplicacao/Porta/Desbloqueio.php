<?php

namespace Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta;

use Prometheus\Biblioteca\Bloqueio\Posse;

/**
 * Tira o check-out de um registro, só se a posse ainda é a que o bloqueio leu.
 */
interface Desbloqueio
{
    /**
     * @param   string  $contexto  com_prometheus_<capacidade>.<entidade>.
     * @param   int     $id        Registro.
     * @param   Posse   $comoLida  A posse que a tela mostrou.
     *
     * @return  bool  false se a posse mudou desde então (encerrada, passou a outra pessoa ou foi pega de novo).
     */
    public function liberar(string $contexto, int $id, Posse $comoLida): bool;
}
