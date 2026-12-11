<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;

/**
 * Referência a um registro numa tela (ADR 0016 e 0018): link para consultá-lo quando quem vê pode entrar no componente
 * dono; senão, só o nome. Na lista e no menu, o link leva à página do registro; de dentro de uma ficha ou formulário
 * (janela), abre a consulta só para leitura dele na janela do Joomla (joomla-dialog), com "Abrir como página" para a
 * página do registro (script janela.js do tpl_prometheus_admin). O componente dono continua conferindo a permissão.
 *
 * @var array{nome: string, opcao: string, ficha: string, id: int, janela?: bool, pagina?: string} $displayData
 */
$nome  = htmlspecialchars($displayData['nome'], ENT_QUOTES, 'UTF-8');
$opcao = $displayData['opcao'];
$id    = (int) $displayData['id'];
$app   = Factory::getApplication();
$quem  = $app->getIdentity();

if ($id <= 0 || $quem === null || !$quem->authorise('core.manage', $opcao)) {
    echo $nome;

    return;
}

$pagina = $displayData['pagina']
    ?? 'index.php?option=' . $opcao . '&task=' . $displayData['ficha'] . '.edit&id=' . $id;
$href   = htmlspecialchars(Route::_($pagina, false), ENT_QUOTES, 'UTF-8');

if (empty($displayData['janela'])) {
    echo '<a href="' . $href . '">' . $nome . '</a>';

    return;
}

if ($app instanceof CMSWebApplicationInterface) {
    $app->getDocument()->getWebAssetManager()->useScript('joomla.dialog-autocreate');
}

$janela = json_encode([
    'popupType'  => 'iframe',
    'src'        => Route::_(
        'index.php?option=' . $opcao . '&view=leitura&ficha=' . $displayData['ficha'] . '&id=' . $id
            . '&tmpl=component',
        false
    ),
    'textHeader' => $displayData['nome'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
?>
<a href="<?php echo $href; ?>" data-prometheus-abre-janela
    data-joomla-dialog="<?php echo htmlspecialchars($janela, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $nome; ?></a>
