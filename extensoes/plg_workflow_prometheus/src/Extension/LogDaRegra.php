<?php

namespace Prometheus\Plugin\Workflow\Prometheus\Extension;

use Joomla\CMS\Log\Log;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Falhas da regra das transições no log do Prometheus (administrator/logs/prometheus.php).
 */
final class LogDaRegra
{
    private const CATEGORIA = 'prometheus';

    public static function registrar(string $onde, \Throwable $erro): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, [self::CATEGORIA]);
        Log::add(
            'regra das transições: ' . $onde . ': ' . $erro::class . ': ' . $erro->getMessage(),
            Log::ERROR,
            self::CATEGORIA
        );
    }
}
