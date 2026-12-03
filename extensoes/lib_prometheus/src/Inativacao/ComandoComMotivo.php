<?php

namespace Prometheus\Biblioteca\Inativacao;

/**
 * Pedido de inativar, reativar ou excluir definitivamente um registro, com o motivo como o usuário o escreveu.
 */
final class ComandoComMotivo
{
    /**
     * @param   int     $id         Registro.
     * @param   int     $usuarioId  Quem age.
     * @param   string  $motivo     Texto digitado; vazio é recusado pelo caso de uso (MotivoVazio).
     */
    public function __construct(
        public readonly int $id,
        public readonly int $usuarioId,
        public readonly string $motivo
    ) {
    }
}
