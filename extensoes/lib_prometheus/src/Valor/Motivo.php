<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Motivo de uma ação que o exige, como a inativação (RD-10); nunca vazio.
 */
final class Motivo
{
    public readonly string $texto;

    /**
     * @param   string  $texto  O que o usuário escreveu; os espaços nas pontas saem.
     *
     * @throws  MotivoVazio
     */
    public function __construct(string $texto)
    {
        $this->texto = trim($texto);

        if ($this->texto === '') {
            throw new MotivoVazio();
        }
    }
}
