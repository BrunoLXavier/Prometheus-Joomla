<?php

namespace Prometheus\Biblioteca\Dominio;

/**
 * Porta dos domínios; o adaptador fica no com_prometheus_configuracao.
 */
interface RepositorioDeDominios
{
    /**
     * @param   string  $dominio  Código do domínio.
     *
     * @return  list<ValorDeDominio>  Os valores ativos, na ordem do domínio.
     */
    public function valoresAtivos(string $dominio): array;

    /**
     * @param   string  $dominio  Código do domínio.
     * @param   string  $codigo   Código do valor.
     *
     * @return  ValorDeDominio  Ativo ou inativo: um registro antigo pode guardar um valor já inativo.
     */
    public function valor(string $dominio, string $codigo): ValorDeDominio;
}
