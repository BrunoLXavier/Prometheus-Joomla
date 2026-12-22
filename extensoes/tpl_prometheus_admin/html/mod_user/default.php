<?php

// Override de administrator/modules/mod_user/tmpl/default.php (Joomla 6.2.2): o menu do usuário termina com a versão
// do pacote e a data da instalação (RI-54), traz os dois prazos da sessão (RS-03) e, ao lado dele, a pílula com o
// prazo mais perto, que o sessao.js do template preenche; o resto é o original.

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
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;

/** @var \Joomla\CMS\Application\AdministratorApplication $app */
/** @var \Joomla\CMS\User\User $user */

$hideLinks = $app->getInput()->getBool('hidemainmenu');
?>
<?php // A classe dropdown: sem ela, o script do Atum leva o item do cabeçalho para o menu "…" nas telas estreitas. ?>
<div class="header-item-content dropdown d-none" data-prometheus-sessao-pilula role="timer">
    <span class="d-inline-flex align-items-center gap-1 rounded-pill border px-2 small fw-semibold text-nowrap">
        <span class="icon-clock" aria-hidden="true"></span>
        <span class="d-none d-md-inline"><?php echo Text::_('TPL_PROMETHEUS_ADMIN_SESSAO_ROTULO'); ?></span>
        <span data-prometheus-sessao-numero></span>
    </span>
</div>
<?php
if ($hideLinks) {
    return;
}

$tParams           = $app->getTemplate(true)->params;
// Not all templates support a colorScheme
$colorSchemeSwitch = !!$tParams->get('colorScheme');

// Só as duas colunas do pacote, numa consulta leve a cada página; sem o pacote, o menu fica como o original.
$db      = Factory::getContainer()->get(DatabaseInterface::class);
$query   = $db->createQuery()
    ->select($db->quoteName(['manifest_cache', 'params']))
    ->from($db->quoteName('#__extensions'))
    ->where($db->quoteName('type') . ' = ' . $db->quote('package'))
    ->where($db->quoteName('element') . ' = ' . $db->quote('pkg_prometheus'));
$pacote  = $db->setQuery($query)->loadObject();
$versao  = (string) (json_decode((string) ($pacote->manifest_cache ?? ''), true)['version'] ?? '');
$data    = (string) (json_decode((string) ($pacote->params ?? ''), true)['instalado_em'] ?? '');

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
        <div class="dropdown-item-text small d-none" data-prometheus-sessao-uso></div>
        <div class="dropdown-item-text small d-none" data-prometheus-sessao-dia></div>
        <div class="dropdown-divider d-none" data-prometheus-sessao-divisor></div>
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
                        DataNaTela::diaDoInstante($data)
                    )
                    : Text::sprintf('TPL_PROMETHEUS_ADMIN_VERSAO_SEM_DATA', $versao); ?>
                <br>
                <?php echo Text::sprintf('TPL_PROMETHEUS_ADMIN_JOOMLA', (new Version())->getShortVersion()); ?>
            </div>
        <?php endif; ?>
    </div>
</div>
