<?php

namespace Prometheus\Biblioteca\FiltroDaEmpresa;

/**
 * Filtro único da RN-18: tudo que sai para a empresa (portal, documentos, e-mails, exportação) passa por ele.
 */
interface FiltroDaEmpresa
{
    /**
     * @param   array<array-key, mixed>  $dados  O que sairia para a empresa.
     *
     * @return  array<array-key, mixed>  O mesmo, sem as chaves proibidas, em qualquer nível.
     */
    public function filtrar(array $dados): array;
}
