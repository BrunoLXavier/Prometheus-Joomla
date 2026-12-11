<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\PerfilAdministrador;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\PessoasDaDispensa;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os grupos de usuários do Joomla, com a herança da ACL (quem está num grupo abaixo do grupo de dispensa também
 * dispensa), e o perfil Administrador pelo serviço público da Configuração; sem ela, ninguém é Administrador.
 */
final class PessoasDaDispensaJoomla implements PessoasDaDispensa
{
    public function estaNoGrupo(int $usuarioId, int $grupoId): bool
    {
        return $usuarioId > 0 && \in_array($grupoId, array_map('intval', Access::getGroupsByUser($usuarioId)), true);
    }

    public function ehAdministrador(int $usuarioId): bool
    {
        $configuracao = Factory::getApplication()->bootComponent(Fontes::CONFIGURACAO);

        return $configuracao instanceof PerfilAdministrador && $configuracao->ehAdministrador($usuarioId);
    }
}
