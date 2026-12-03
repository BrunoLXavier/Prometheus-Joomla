<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Chama a semente (SementeDoComponente) de um componente instalado na mesma requisição.
 */
final class SementesDosComponentes
{
    /**
     * @return  bool  Se o componente tem semente e ela rodou; false se ele não tem semente ou está desligado.
     *
     * @throws  \Throwable  O que a semente lançar.
     */
    public static function semear(Extension $componente): bool
    {
        if ($componente->type !== 'component' || !$componente->enabled) {
            return false;
        }

        self::registrarNamespace($componente);
        $extensao = Factory::getApplication()->bootComponent((string) $componente->element);

        if (!$extensao instanceof SementeDoComponente) {
            return false;
        }

        $extensao->semear();

        return true;
    }

    /**
     * O mapa de namespaces do Joomla foi lido no início da requisição, antes de o componente novo existir.
     */
    public static function registrarNamespace(Extension $componente): void
    {
        $manifesto = json_decode((string) $componente->manifest_cache, true);
        $namespace = \is_array($manifesto) ? trim((string) ($manifesto['namespace'] ?? '')) : '';

        if ($namespace === '') {
            return;
        }

        $carregador = include JPATH_LIBRARIES . '/vendor/autoload.php';
        $carregador->setPsr4(
            $namespace . '\\Administrator\\',
            JPATH_ADMINISTRATOR . '/components/' . $componente->element . '/src'
        );
    }
}
