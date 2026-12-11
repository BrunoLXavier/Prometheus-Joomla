<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * Onde fica a falha que não deve parar o caso de uso, para o Administrador achar depois.
 */
interface RegistroDeFalhas
{
    public function registrar(string $mensagem): void;
}
