<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * A empresa da prospecção, lida do cadastro das Empresas.
 */
interface EmpresasDaProspeccao
{
    /**
     * @return  array{raiz: string, ativa: bool}|null  null se não existe.
     */
    public function empresa(int $id): ?array;
}
