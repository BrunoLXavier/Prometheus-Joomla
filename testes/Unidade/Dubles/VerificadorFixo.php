<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

/**
 * Dublê da verificação de dependências: devolve sempre a mesma lista.
 */
final class VerificadorFixo implements VerificadorDeDependencias
{
    /**
     * @param   list<Dependencia>  $dependencias  O que depende do registro.
     */
    public function __construct(private readonly array $dependencias = [])
    {
    }

    public function dependencias(int $id): array
    {
        return $this->dependencias;
    }
}
