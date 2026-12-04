<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

/**
 * A empresa recém-gravada cuja raiz pode precisar de sigla (RF-ORG-006).
 */
final class PedidoDeSigla
{
    /**
     * @param   string  $raiz         8 posições.
     * @param   string  $razaoSocial  Razão social da empresa gravada.
     * @param   int     $empresaId    A empresa gravada, cuja trilha registra a sigla gerada.
     * @param   int     $usuarioId    Quem grava.
     */
    public function __construct(
        public readonly string $raiz,
        public readonly string $razaoSocial,
        public readonly int $empresaId,
        public readonly int $usuarioId
    ) {
    }
}
