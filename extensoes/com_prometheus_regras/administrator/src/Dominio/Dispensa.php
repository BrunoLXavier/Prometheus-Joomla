<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Dispensa concedida de um requisito para um registro (RN-71, decisão 5B). Vale enquanto ativa, mesmo que o grupo de
 * dispensa do requisito mude depois; quem concedeu ou o Administrador a encerra antes de o registro sair da etapa.
 */
final class Dispensa
{
    public function __construct(
        public readonly int $id,
        public readonly int $concedidaPor,
        public readonly SituacaoDaDispensa $situacao
    ) {
    }

    /**
     * @param   int   $usuarioId      Quem pede o encerramento à mão.
     * @param   bool  $administrador  Se quem pede é do perfil Administrador.
     *
     * @throws  DispensaRecusada  JA_ENCERRADA ou SO_QUEM_CONCEDEU.
     */
    public function conferirEncerramentoPor(int $usuarioId, bool $administrador): void
    {
        if ($this->situacao === SituacaoDaDispensa::Encerrada) {
            throw new DispensaRecusada(DispensaRecusada::JA_ENCERRADA);
        }

        if ($usuarioId !== $this->concedidaPor && !$administrador) {
            throw new DispensaRecusada(DispensaRecusada::SO_QUEM_CONCEDEU);
        }
    }
}
