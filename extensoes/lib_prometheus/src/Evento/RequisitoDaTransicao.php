<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Resposta de um componente a um requisito pedido para a transição de um registro de outro.
 */
final class RequisitoDaTransicao
{
    /**
     * @param   string  $codigo     Código do requisito pedido (o do cadastro no com_prometheus_regras).
     * @param   string  $descricao  O que falta, já traduzido por quem impõe.
     * @param   bool    $cumprido   Se o registro já cumpre o requisito.
     * @param   string  $link       URL interna (não roteada) onde se cumpre o requisito; vazia se não houver.
     */
    public function __construct(
        public readonly string $codigo,
        public readonly string $descricao,
        public readonly bool $cumprido,
        public readonly string $link = ''
    ) {
    }
}
