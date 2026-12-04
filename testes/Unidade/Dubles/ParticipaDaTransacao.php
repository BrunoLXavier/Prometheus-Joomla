<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

/**
 * Dublê que guarda estado e volta a ele quando a transação em memória se desfaz, como as tabelas no banco.
 */
interface ParticipaDaTransacao
{
    /**
     * @return  array<string, mixed>  Cópia do estado, antes do trabalho.
     */
    public function estado(): array;

    /**
     * @param   array<string, mixed>  $estado  A cópia que estado() devolveu.
     */
    public function restaurar(array $estado): void;
}
