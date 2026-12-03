<?php

namespace Prometheus\Plugin\System\Ficha\Evento;

/**
 * Requisito que uma extensão impõe a uma transição do fluxo de trabalho de um registro de outra.
 */
final class RequisitoDaTransicao
{
    /**
     * @param   string  $origem     Extensão que impõe o requisito (por exemplo com_prometheus_pocsatelite).
     * @param   string  $descricao  O que falta, já traduzido por quem impõe.
     * @param   bool    $cumprido   Se o registro já cumpre o requisito.
     * @param   string  $link       URL interna (não roteada) onde se cumpre o requisito; vazia se não houver.
     */
    public function __construct(
        public readonly string $origem,
        public readonly string $descricao,
        public readonly bool $cumprido,
        public readonly string $link = ''
    ) {
    }
}
