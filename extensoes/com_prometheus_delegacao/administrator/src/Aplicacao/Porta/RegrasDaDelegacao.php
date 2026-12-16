<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;

/**
 * Os números e as listas da delegação, sempre os vigentes: os limites de condução (RN-34, conducao.limite_por_lider)
 * e de execução (RN-35, execucao.limite_por_responsavel) e as decisões da fila esgotada (RN-38, domínio
 * decisao_fila_esgotada).
 */
interface RegrasDaDelegacao
{
    /**
     * @param   string  $tipo  Delegacao::TIPOS.
     *
     * @return  int|null  O limite vigente do tipo; null sem o parâmetro.
     */
    public function limite(string $tipo = Delegacao::CONDUCAO): ?int;

    public function decisaoValida(string $codigo): bool;
}
