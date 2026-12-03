<?php

namespace Prometheus\Plugin\System\Ficha\Evento;

/**
 * Aba que uma extensão acrescenta à ficha de um registro de outra.
 */
final class AbaDaFicha
{
    /**
     * @param   string  $chave   Identificador da aba (letras, dígitos e sublinhado).
     * @param   string  $titulo  Chave de idioma do título; quem monta a ficha a traduz.
     * @param   int     $ordem   Posição: menor vem antes.
     * @param   string  $html    Conteúdo já escapado por quem o produz.
     */
    public function __construct(
        public readonly string $chave,
        public readonly string $titulo,
        public readonly int $ordem,
        public readonly string $html
    ) {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $chave)) {
            throw new \InvalidArgumentException('chave');
        }
    }
}
