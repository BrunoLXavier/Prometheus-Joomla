<?php

namespace Prometheus\Plugin\User\Senha\Extension;

use Joomla\CMS\Log\Log;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A falha do plugin no log do Prometheus (prometheus.php), sem dado do usuário.
 */
final class RegistroNoLog
{
    public static function erro(\Throwable $erro): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add('senha: ' . $erro::class . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');
    }
}
