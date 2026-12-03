<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Plugin\Workflow\Prometheus\Extension\Prometheus;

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
            $container->lazy(Prometheus::class, function () {
                $plugin = new Prometheus((array) PluginHelper::getPlugin('workflow', 'prometheus'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            })
        );
    }
};
