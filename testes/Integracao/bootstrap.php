<?php

// Arranque do PHPUnit de integração: carrega o Joomla instalado, com a aplicação da administração.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Testes de integração (ADR 0007): rodam dentro do contêiner do Joomla 6.2, com o pkg_prometheus instalado pelo
 * ferramentas/preparar-integracao.sh, contra o banco de verdade. As classes do Prometheus vêm da instalação (o mapa
 * de namespaces do Joomla), não de extensoes/: o que se testa é o que foi instalado.
 */

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\CMS\Application\AdministratorApplication;

const _JEXEC = 1;

$raiz = getenv('JOOMLA_RAIZ') ?: '/var/www/html';

if (!is_file($raiz . '/configuration.php')) {
    fwrite(STDERR, "Integração: não há Joomla instalado em {$raiz}; rode ferramentas/preparar-integracao.sh.\n");
    exit(2);
}

/** @var ClassLoader $carregador */
$carregador = require __DIR__ . '/../../vendor/autoload.php';
$carregador->addPsr4('Prometheus\\Testes\\Integracao\\', __DIR__);

\define('JPATH_BASE', $raiz . '/administrator');
require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

// O vendor do repositório (PHPUnit e ferramentas) e o do Joomla têm pacotes em comum (PSR, Symfony Console). O
// Composer registra cada carregador na frente dos outros, então o do Joomla, carregado por último, vence; se não
// vencer, as classes do núcleo rodariam com versões que ele não conhece.
$psr = (string) (new ReflectionClass(Psr\Container\ContainerInterface::class))->getFileName();

if (!str_starts_with($psr, JPATH_LIBRARIES)) {
    fwrite(STDERR, "Integração: Psr\\Container veio de {$psr}, não do Joomla.\n");
    exit(2);
}

// Endereço da requisição que a aplicação web lê ao nascer (sem servidor web, como o populateHttpHost() da CLI).
$_SERVER['HTTP_HOST']   = 'joomla.invalid';
$_SERVER['REQUEST_URI'] = '/administrator/index.php';
$_SERVER['SCRIPT_NAME'] = '/administrator/index.php';
$_SERVER['HTTPS']       = 'off';

$container = Factory::getContainer();
$container->alias('session', 'session.cli')
    ->alias('JSession', 'session.cli')
    ->alias(Joomla\CMS\Session\Session::class, 'session.cli')
    ->alias(Joomla\Session\Session::class, 'session.cli')
    ->alias(Joomla\Session\SessionInterface::class, 'session.cli');

// A aplicação da administração, onde os componentes do Prometheus rodam (a da CLI não monta rotas, por exemplo).
$aplicacao            = $container->get(AdministratorApplication::class);
Factory::$application = $aplicacao;
$aplicacao->createExtensionNamespaceMap();

// O idioma padrão do site; a aplicação só o carrega no initialiseApp(), que a requisição de verdade chama.
$aplicacao->loadLanguage(
    $container->get(Joomla\CMS\Language\LanguageFactoryInterface::class)
        ->createLanguage((string) $aplicacao->get('language', 'en-GB'), false)
);
// O Text:: do núcleo lê o idioma da Factory; na requisição de verdade é o mesmo objeto do da aplicação.
Factory::$language = $aplicacao->getLanguage();

// Quem age nos testes é o Super User que o instalador criou (ferramentas/preparar-integracao.sh).
$db    = $container->get(Joomla\Database\DatabaseInterface::class);
$admin = (int) $db->setQuery(
    $db->createQuery()->select('id')->from('#__users')->where($db->quoteName('username') . ' = ' . $db->quote('admin'))
)->loadResult();
if ($admin === 0) {
    fwrite(STDERR, "Integração: o usuário admin não existe neste Joomla; rode ferramentas/preparar-integracao.sh.\n");
    exit(2);
}

$aplicacao->loadIdentity(new User($admin));
