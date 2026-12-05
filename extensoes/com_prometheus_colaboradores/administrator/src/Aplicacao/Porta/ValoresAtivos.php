<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta;

/**
 * Porta dos domínios da Configuração (RD-19): se um código é valor ativo de um domínio.
 */
interface ValoresAtivos
{
    public function ativo(string $dominio, string $codigo): bool;
}
