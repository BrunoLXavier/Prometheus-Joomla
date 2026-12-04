<?php

// Só define constantes, como o Joomla ao iniciar.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Constantes que o Joomla define ao iniciar (includes/defines.php, includes/framework.php). O PHPStan só precisa
 * saber que existem e de que tipo são; o valor não importa.
 */

\define('_JEXEC', 1);
\define('JPATH_ADMINISTRATOR', '');
\define('JPATH_LIBRARIES', '');
\define('JPATH_PLUGINS', '');
\define('JPATH_ROOT', '');
\define('JPATH_SITE', '');
\define('JVERSION', '6.2.2');
