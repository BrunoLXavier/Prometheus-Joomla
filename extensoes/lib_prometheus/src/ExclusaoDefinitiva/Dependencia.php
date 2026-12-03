<?php

namespace Prometheus\Biblioteca\ExclusaoDefinitiva;

/**
 * O que depende do registro e impede a exclusão definitiva (RF-BAS-002), para a tela listar com o link.
 */
final class Dependencia
{
    /**
     * @param   string  $descricao   O que depende, já no idioma de quem vê (por exemplo "Empresas com este porte").
     * @param   int     $quantidade  Quantos.
     * @param   string  $link        Onde ver; vazio para quem não pode ver.
     */
    public function __construct(
        public readonly string $descricao,
        public readonly int $quantidade,
        public readonly string $link
    ) {
        if ($descricao === '' || $quantidade <= 0) {
            throw new \InvalidArgumentException('dependencia');
        }
    }
}
