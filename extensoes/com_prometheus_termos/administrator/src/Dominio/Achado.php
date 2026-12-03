<?php

namespace Prometheus\Component\Termos\Administrator\Dominio;

/**
 * Um sinônimo proibido achado num texto: a palavra, o termo a usar no lugar dela e de que termo do dicionário ela é.
 */
final class Achado
{
    public function __construct(
        public readonly string $sinonimo,
        public readonly string $termo,
        public readonly int|string $chaveDoTermo
    ) {
    }
}
