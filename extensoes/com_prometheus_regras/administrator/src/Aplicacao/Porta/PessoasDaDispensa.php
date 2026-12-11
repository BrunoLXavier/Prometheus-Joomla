<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao\Porta;

/**
 * Quem pode conceder e encerrar uma dispensa: o grupo de dispensa do requisito concede; quem concedeu ou o perfil
 * Administrador encerram à mão.
 */
interface PessoasDaDispensa
{
    /**
     * @return  bool  Se a pessoa está no grupo (ou num grupo abaixo dele, como a ACL do Joomla herda).
     */
    public function estaNoGrupo(int $usuarioId, int $grupoId): bool;

    public function ehAdministrador(int $usuarioId): bool;
}
