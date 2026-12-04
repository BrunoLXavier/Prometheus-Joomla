<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

/**
 * "Vincular contato existente" na ficha da empresa: liga um contato que já existe à empresa, com o cargo nela.
 */
final class PedidoDeVinculo
{
    /**
     * @param   int     $contatoId  O contato escolhido.
     * @param   int     $empresaId  A empresa da ficha.
     * @param   string  $cargo      Cargo na empresa; vazio se não informado.
     * @param   int     $usuarioId  Quem vincula.
     */
    public function __construct(
        public readonly int $contatoId,
        public readonly int $empresaId,
        public readonly string $cargo,
        public readonly int $usuarioId
    ) {
    }
}
