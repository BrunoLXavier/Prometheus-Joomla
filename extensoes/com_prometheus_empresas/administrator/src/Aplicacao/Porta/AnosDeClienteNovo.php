<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao\Porta;

/**
 * Porta do parâmetro cliente.anos_cliente_novo (RN-25), que vem das Regras (RF-REG-005).
 */
interface AnosDeClienteNovo
{
    /**
     * @throws  ParametroSemVigencia  Parâmetro sem vigência.
     */
    public function anos(): int;
}
