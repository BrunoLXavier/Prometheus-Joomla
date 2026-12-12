<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

/**
 * Os números e as listas da delegação, sempre os vigentes: o limite de condução (RN-34, conducao.limite_por_lider) e
 * as decisões da fila esgotada (RN-38, domínio decisao_fila_esgotada).
 */
interface RegrasDaDelegacao
{
    /**
     * @return  int|null  O limite vigente; null sem o parâmetro.
     */
    public function limite(): ?int;

    public function decisaoValida(string $codigo): bool;
}
