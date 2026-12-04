<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

/**
 * O contato que se quer gravar, como veio do formulário.
 */
final class PedidoDeContato
{
    /**
     * @param   int                   $id        O contato; 0 se é novo.
     * @param   array<string, mixed>  $campos    nome, email, telefone e finalidade.
     * @param   iterable<mixed>       $empresas  As linhas de empresas, cada uma com empresa_id e cargo.
     */
    public function __construct(
        public readonly int $id,
        public readonly array $campos,
        public readonly iterable $empresas
    ) {
    }
}
