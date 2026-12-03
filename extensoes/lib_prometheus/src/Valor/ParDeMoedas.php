<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Par de uma cotação: a moeda cotada e a moeda base para a qual vale (RD-16).
 */
final class ParDeMoedas
{
    /**
     * @param   Moeda  $de    Moeda cotada.
     * @param   Moeda  $para  Moeda base em que a cotação está.
     */
    public function __construct(public readonly Moeda $de, public readonly Moeda $para)
    {
        if ($de->igual($para)) {
            throw new \InvalidArgumentException('para: igual à moeda cotada');
        }
    }

    public function igual(self $outro): bool
    {
        return $this->de->igual($outro->de) && $this->para->igual($outro->para);
    }
}
