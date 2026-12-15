<?php

// Override de administrator/modules/mod_menu/tmpl/default.php (Joomla 6.2.2), ADR 0015 e decisão 4C (PEN-209): o
// CssMenu tira o item do com_privacy de quem não tem core.admin global (CssMenu::preprocess()) antes de chegar ao
// layout, e a classe não se sobrescreve sem mexer no núcleo. Por isso, só no menu "Prometheus" (preset prometheus),
// quem tem core.admin no ativo com_privacy, como o Administrador do Prometheus, recebe de volta o item "Pedidos de
// privacidade", lido do próprio preset, no grupo dele (Sistema). Do mesmo modo, o item "Dispensas" (grupo Regras), que
// o núcleo tira de quem não tem core.manage nas Regras, volta para quem está no grupo de dispensa de algum requisito
// (quem concede encerra a própria), e o item "Versões do questionário" sai de quem não tem prometheus.questionario.
// Os outros itens seguem o critério do núcleo. O resto é o original.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Menu\AdministratorMenuItem;
use Joomla\CMS\Tree\NodeInterface;
use Joomla\Component\Menus\Administrator\Helper\MenusHelper;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

/** @var \Joomla\CMS\Application\AdministratorApplication $app */
/** @var \Joomla\Registry\Registry $params */
/** @var \Joomla\Module\Menu\Administrator\Menu\CssMenu $menu */
/** @var \Joomla\CMS\Menu\AdministratorMenuItem $root */
/** @var \stdClass $module */
/** @var bool $enabled */

$doc       = $app->getDocument();
$class     = $enabled ? 'nav flex-column main-nav' : 'nav flex-column main-nav disabled';

/** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $doc->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_cpanel');
$wa->useScript('metismenujs')
    ->registerAndUseScript('mod_menu.admin-menu', 'mod_menu/admin-menu.min.js', [], ['defer' => true], ['metismenujs'])
    ->useScript('com_cpanel.admin-system-loader');

$usuario   = $app->getIdentity();
$pedidos   = 'index.php?option=com_privacy&view=requests';
$dispensas = 'index.php?option=com_prometheus_regras&view=dispensas';
$voltam    = [];

if ($params->get('preset') === 'prometheus' && $params->get('menutype', '*') === '*' && $usuario !== null) {
    if (
        !$usuario->authorise('core.admin') && $usuario->authorise('core.admin', 'com_privacy')
        && ComponentHelper::isEnabled('com_privacy')
    ) {
        $voltam[] = $pedidos;
    }

    $regras = ComponentHelper::isEnabled('com_prometheus_regras')
        && !$usuario->authorise('core.manage', 'com_prometheus_regras')
        ? $app->bootComponent('com_prometheus_regras') : null;

    if ($regras instanceof RegrasService && $regras->podeVerAsDispensas()) {
        $voltam[] = $dispensas;
    }
}

// Leva do preset para o menu montado o item e os grupos acima dele que o núcleo tirou por ficarem vazios; um grupo que
// ficou no menu recebe o item no fim.
$recolocar = static function (NodeInterface $fonte, NodeInterface $destino, string $link) use (&$recolocar): void {
    foreach ($fonte->getChildren() as $item) {
        if (!$item instanceof AdministratorMenuItem) {
            continue;
        }

        if ($item->link === $link) {
            $destino->addChild($item);
            continue;
        }

        if (!\in_array($link, array_column($item->getChildren(true), 'link'), true)) {
            continue;
        }

        $grupo = current(array_filter(
            $destino->getChildren(),
            fn ($d) => $d instanceof AdministratorMenuItem && $d->title === $item->title
        )) ?: null;

        if ($grupo === null) {
            $grupo = new AdministratorMenuItem(['title' => $item->title, 'type' => $item->type]);
            $grupo->class = $item->class;
            $destino->addChild($grupo);
        }

        $recolocar($item, $grupo, $link);
    }
};

// O preset se lê uma vez, para todos os itens que voltam.
$preset = $voltam === [] ? null : MenusHelper::loadPreset('prometheus', false);

foreach ($voltam as $link) {
    $recolocar($preset, $root, $link);
}

// As Versões do questionário pedem prometheus.questionario, não só core.manage nas Demandas: sem ela, o item sai, e
// o grupo dele também, se ficar vazio.
$versoes = 'index.php?option=com_prometheus_demandas&view=versoes';
$tirar   = static function (NodeInterface $no) use (&$tirar, $versoes): void {
    foreach ($no->getChildren() as $item) {
        $tirar($item);

        $vazio = $item instanceof AdministratorMenuItem && $item->type === 'heading' && !$item->hasChildren();

        if ($vazio || ($item instanceof AdministratorMenuItem && $item->link === $versoes)) {
            $no->removeChild($item);
        }
    }
};

$semQuestionario = !$usuario?->authorise('prometheus.questionario', 'com_prometheus_demandas');

if ($params->get('preset') === 'prometheus' && $semQuestionario) {
    foreach ($root->getChildren() as $prometheus) {
        $tirar($prometheus);
    }
}

// Recurse through children of root node if they exist
if ($root->hasChildren()) {
    echo '<nav class="main-nav-container" aria-label="' . Text::_('MOD_MENU_ARIA_MAIN_MENU') . '">';
    echo '<ul id="menu' . $module->id . '" class="' . $class . '">' . "\n";

    // WARNING: Do not use direct 'include' or 'require' as it is important to isolate the scope for each call
    $menu->renderSubmenu(ModuleHelper::getLayoutPath('mod_menu', 'default_submenu'), $root);

    echo "</ul></nav>\n";
}
