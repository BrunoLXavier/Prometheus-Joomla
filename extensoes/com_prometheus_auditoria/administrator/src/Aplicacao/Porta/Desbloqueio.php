<?php

namespace Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta;

/**
 * Tira o check-out de um registro, só se ainda é de quem o bloqueio diz.
 */
interface Desbloqueio
{
    /**
     * @param   string  $contexto  com_prometheus_<capacidade>.<entidade>.
     * @param   int     $id        Registro.
     * @param   int     $deQuem    Quem tinha o registro aberto.
     *
     * @return  bool  false se o registro já não estava com essa pessoa.
     */
    public function liberar(string $contexto, int $id, int $deQuem): bool;
}
