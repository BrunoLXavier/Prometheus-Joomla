<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\User\UserHelper;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CodigoDoPedido;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Confere o código como o núcleo (UserHelper::verifyPassword, que compara em tempo constante). Sem hash, confere
 * contra um bcrypt de um texto aleatório que ninguém conhece, com o custo que o PHP 8.4 usa no hash do núcleo, e
 * devolve false: o tempo da resposta não diz se o e-mail tem pedido pendente.
 */
final class CodigoDoPedidoJoomla implements CodigoDoPedido
{
    private const HASH_QUALQUER = '$2y$12$8EHiyJgjp9OEe4V5.xnZ7uX4cD1IF7QZgVSi8wJdD7XrpIg94qW.u';

    public function confere(string $codigo, string $hash): bool
    {
        if ($hash === '') {
            UserHelper::verifyPassword($codigo, self::HASH_QUALQUER);

            return false;
        }

        return UserHelper::verifyPassword($codigo, $hash);
    }
}
