<?php

// Override de administrator/modules/mod_user/tmpl/default.php (Joomla 6.2.2): o menu do usuário termina com a versão
// do pacote e a data da instalação (RI-54); o resto é o original.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Instalacao\RegistroDaInstalacao;

/** @var \Joomla\CMS\Application\AdministratorApplication $app */
/** @var \Joomla\CMS\User\User $user */

$hideLinks = $app->getInput()->getBool('hidemainmenu');

if ($hideLinks) {
    return;
}

$tParams           = $app->getTemplate(true)->params;
// Not all templates support a colorScheme
$colorSchemeSwitch = !!$tParams->get('colorScheme');

// Sem a biblioteca (template instalado fora do pacote), o menu fica como o original.
$registro = class_exists(RegistroDaInstalacao::class)
    ? new RegistroDaInstalacao(Factory::getContainer()->get(DatabaseInterface::class), 'pkg_prometheus')
    : null;
$versao   = $registro?->versao() ?? '';
$data     = $registro?->feito['instalado_em'] ?? '';

// Load the Bootstrap Dropdown
HTMLHelper::_('bootstrap.dropdown', '.dropdown-toggle');
?>
<div class="header-item-content dropdown header-profile">
    <button class="dropdown-toggle d-flex align-items-center ps-0 py-0" data-bs-toggle="dropdown" type="button"
    data-bs-auto-close="outside" title="<?php echo Text::_('MOD_USER_MENU'); ?>">
        <span class="header-item-icon">
            <span class="icon-user-circle" aria-hidden="true"></span>
        </span>
        <span class="header-item-text">
            <?php echo Text::_('MOD_USER_MENU'); ?>
        </span>
        <span class="icon-angle-down" aria-hidden="true"></span>
    </button>
    <div class="dropdown-menu dropdown-menu-end">
        <div class="dropdown-header">
            <span class="icon-user-circle icon-fw" aria-hidden="true"></span>
            <?php echo Text::sprintf('MOD_USER_TITLE', $user->name); ?>
        </div>
        <?php $uri   = Uri::getInstance(); ?>
        <?php
        $conta = 'index.php?option=com_users&task=user.edit&id=' . $user->id . '&return=' . base64_encode($uri);
        ?>
        <?php $route = $conta . '#attrib-user_details'; ?>
        <a class="dropdown-item" href="<?php echo Route::_($route); ?>">
            <span class="icon-user icon-fw" aria-hidden="true"></span>
            <?php echo Text::_('MOD_USER_EDIT_ACCOUNT'); ?>
        </a>
        <?php if ($colorSchemeSwitch) : ?>
            <button type="button" class="dropdown-item" data-color-scheme-switch>
                <span class="d-dark-scheme-none">
                    <span class="fa fa-sun icon-fw me-1" aria-hidden="true"></span>
                    <?php echo Text::_('MOD_USER_LIGHTDARK_MODE'); ?>
                </span>
                <span class="d-light-scheme-none">
                    <span class="fa fa-moon icon-fw me-1" aria-hidden="true"></span>
                    <?php echo Text::_('MOD_USER_LIGHTDARK_MODE'); ?>
                </span>
            </button>
        <?php endif; ?>
        <?php $route = $conta . '#attrib-accessibility'; ?>
        <a class="dropdown-item" href="<?php echo Route::_($route); ?>">
            <span class="icon-universal-access icon-fw" aria-hidden="true"></span>
            <?php echo Text::_('MOD_USER_ACCESSIBILITY_SETTINGS'); ?>
        </a>
        <?php $route = 'index.php?option=com_login&task=logout&amp;' . Session::getFormToken() . '=1'; ?>
        <a class="dropdown-item" href="<?php echo Route::_($route); ?>">
            <span class="icon-power-off icon-fw" aria-hidden="true"></span>
            <?php echo Text::_('JLOGOUT'); ?>
        </a>
        <?php if ($versao !== '') : ?>
            <div class="dropdown-divider"></div>
            <div class="dropdown-item-text small text-body-secondary">
                <?php $versao = htmlspecialchars($versao, ENT_QUOTES, 'UTF-8'); ?>
                <?php echo $data !== ''
                    ? Text::sprintf(
                        'TPL_PROMETHEUS_ADMIN_VERSAO',
                        $versao,
                        HTMLHelper::_('date', $data, Text::_('DATE_FORMAT_LC4'))
                    )
                    : Text::sprintf('TPL_PROMETHEUS_ADMIN_VERSAO_SEM_DATA', $versao); ?>
                <br>
                <?php echo Text::sprintf('TPL_PROMETHEUS_ADMIN_JOOMLA', (new Version())->getShortVersion()); ?>
            </div>
        <?php endif; ?>
    </div>
</div>
