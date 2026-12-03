<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

/**
 * O que a ficha do termo pede para gravar, já filtrado: o id (0 se novo), o termo em cada idioma, a definição e os
 * sinônimos proibidos de cada idioma, separados por vírgula.
 */
final class PedidoDeTermo
{
    /**
     * @param   int                    $id         Termo; 0 se é novo.
     * @param   array<string, string>  $termos     Idioma => termo.
     * @param   string                 $definicao  Definição, em pt-BR.
     * @param   array<string, string>  $sinonimos  Idioma => sinônimos separados por vírgula.
     */
    public function __construct(
        public readonly int $id,
        public readonly array $termos,
        public readonly string $definicao,
        public readonly array $sinonimos
    ) {
    }
}
