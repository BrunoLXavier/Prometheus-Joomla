<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao\Porta;

/**
 * O que a trava da RD-15 pergunta antes de trocar a moeda base.
 */
interface ValoresForaDaMoedaBase
{
    /**
     * @param   string  $moedaBase  Código ISO 4217 da moeda base vigente.
     *
     * @return  bool  Se há valor em dinheiro gravado em moeda diferente dela ou alguma cotação salva.
     */
    public function existem(string $moedaBase): bool;
}
