<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Porta dos parâmetros com vigência; o adaptador fica no com_prometheus_regras.
 */
interface RepositorioDeParametros
{
    /**
     * @param   string  $codigo  Código do parâmetro (por exemplo bloqueio.expira_minutos).
     *
     * @return  Parametro
     */
    public function porCodigo(string $codigo): Parametro;

    /**
     * @param   Parametro  $p  Parâmetro com as vigências a gravar.
     *
     * @return  void
     */
    public function gravar(Parametro $p): void;
}
