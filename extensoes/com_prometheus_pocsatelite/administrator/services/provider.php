<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Component\Pocsatelite\Administrator\Extension\PocsateliteComponent;

return new class () implements ServiceProviderInterface {
    /**
     * @param   Container  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        // O despachante do núcleo exige a fábrica do MVC, mesmo sem telas.
        $container->registerServiceProvider(new MVCFactory('\\Prometheus\\Component\\Pocsatelite'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Prometheus\\Component\\Pocsatelite'));

        $container->set(
            ComponentInterface::class,
            fn (Container $c) => new PocsateliteComponent($c->get(ComponentDispatcherFactoryInterface::class))
        );
    }
};
