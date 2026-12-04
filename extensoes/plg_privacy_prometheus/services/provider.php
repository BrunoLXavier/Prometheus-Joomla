<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Plugin\Privacy\Prometheus\Extension\PrivacidadeDosContatos;

return new class () implements ServiceProviderInterface {
    /**
     * @param   Container  $container  Contêiner do plugin.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(PrivacidadeDosContatos::class, function (Container $container) {
                $plugin = new PrivacidadeDosContatos((array) PluginHelper::getPlugin('privacy', 'prometheus'));
                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            })
        );
    }
};
