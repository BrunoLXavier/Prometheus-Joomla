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

    /**
     * @return  string  A razão social, para a mensagem que cita a empresa; vazio se não existe.
     */
    public function nome(int $id): string;
}
