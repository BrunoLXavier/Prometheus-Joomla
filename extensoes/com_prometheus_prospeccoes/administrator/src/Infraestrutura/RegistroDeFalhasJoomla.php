<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Log\Log;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RegistroDeFalhas;

/**
 * Grava a falha no log do Prometheus (administrator/logs/prometheus.php).
 */
final class RegistroDeFalhasJoomla implements RegistroDeFalhas
{
    public function registrar(string $mensagem): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add($mensagem, Log::ERROR, 'prometheus');
    }
}
