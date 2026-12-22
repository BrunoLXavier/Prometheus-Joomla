<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O visitante sem conta que abre o link de confirmação do e-mail do com_privacy (index.php?option=com_privacy&
 * view=confirm&confirm_token=...) iria à tela de entrada do núcleo, sem como confirmar (RS-21). Vai à página do
 * com_prometheus_contatos, só com o código do link. Só a exibição dessa visão, no site, e só para visitante: quem está
 * conectado segue o núcleo, e o POST do formulário do núcleo também. O destino é fixo; da entrada só sai o código, só
 * com letras e números.
 */
final class PrivacidadeSemLogin
{
    private const DESTINO = 'index.php?option=com_prometheus_contatos&view=confirmar';

    /** O código do núcleo tem 32 caracteres. */
    private const CODIGO_MAXIMO = 64;

    public static function levar(CMSApplicationInterface $app): void
    {
        if (
            !$app instanceof CMSWebApplicationInterface || !self::ehOLinkDoVisitante($app)
            || !ComponentHelper::isEnabled('com_prometheus_contatos')
        ) {
            return;
        }

        $codigo = substr($app->getInput()->get->getAlnum('confirm_token', ''), 0, self::CODIGO_MAXIMO);
        $app->redirect(Route::_(self::DESTINO . ($codigo === '' ? '' : '&codigo=' . $codigo), false));
    }

    private static function ehOLinkDoVisitante(CMSApplicationInterface $app): bool
    {
        $input = $app->getInput();

        return $app->isClient('site') && (bool) $app->getIdentity()?->guest
            && $input->getMethod() === 'GET'
            && $input->getCmd('option', '') === 'com_privacy' && $input->getCmd('view', '') === 'confirm'
            && $input->getCmd('task', 'display') === 'display';
    }
}
