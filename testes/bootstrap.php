<?php

// Arranque do PHPUnit: só registra o carregamento das classes.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Testes de unidade sem Joomla carregado (ADR 0007): o domínio e os casos de uso são PHP puro e se carregam pelo
 * namespace do manifesto de cada extensão, como o Joomla faz. Componente novo entra sozinho, sem mexer aqui.
 */

declare(strict_types=1);

use Composer\Autoload\ClassLoader;

date_default_timezone_set('UTC');

/** @var ClassLoader $carregador */
$carregador = require __DIR__ . '/../vendor/autoload.php';
$extensoes  = dirname(__DIR__) . '/extensoes';

$carregador->addPsr4('Prometheus\\Testes\\', __DIR__);
$carregador->addPsr4('Prometheus\\Biblioteca\\', $extensoes . '/lib_prometheus/src');

foreach (glob($extensoes . '/com_prometheus_*/*.xml') ?: [] as $manifesto) {
    $xml = simplexml_load_file($manifesto);

    if ($xml !== false && $xml->getName() === 'extension' && trim((string) $xml->namespace) !== '') {
        $carregador->addPsr4(
            trim((string) $xml->namespace) . '\\Administrator\\',
            dirname($manifesto) . '/administrator/src'
        );
    }
}
