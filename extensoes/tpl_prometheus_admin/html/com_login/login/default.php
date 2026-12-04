<?php

// Override de administrator/components/com_login/tmpl/login/default.php (Joomla 6.2.2): a tela de entrada aprovada
// (entrega 1) põe o título e a instituição acima do formulário; o resto é o original.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;

// O original pede ao LoginModel do com_login, fora do alcance do PHPStan; o ModuleHelper acha o mesmo módulo e, sem
// ele, também monta um vazio.
$loginmodule = ModuleHelper::getModule('mod_login');
?>
<h2 class="h3 mb-1"><?php echo Text::_('TPL_PROMETHEUS_ADMIN_ENTRAR'); ?></h2>
<p class="text-body-secondary mb-4"><?php echo Text::_('TPL_PROMETHEUS_ADMIN_INSTITUICAO'); ?></p>
<?php
echo ModuleHelper::renderModule($loginmodule, ['id' => 'section-box']);

foreach (ModuleHelper::getModules('login') as $module) {
    if ($module->module !== 'mod_login') {
        echo ModuleHelper::renderModule($module, ['id' => 'section-box']);
    }
}
