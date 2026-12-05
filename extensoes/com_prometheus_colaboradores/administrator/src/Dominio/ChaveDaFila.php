<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Qual fila: a área de enquadramento (código do domínio area) e o tipo.
 */
final class ChaveDaFila
{
    public function __construct(public readonly string $area, public readonly TipoDeFila $tipo)
    {
        if ($area === '') {
            throw new \InvalidArgumentException('area');
        }
    }

    /**
     * @return  string  "area.tipo", único por fila.
     */
    public function texto(): string
    {
        return $this->area . '.' . $this->tipo->value;
    }
}
