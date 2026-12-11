<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;

/**
 * Referência a um registro numa tela (ADR 0016 e 0018): link para consultá-lo quando quem vê pode entrar no componente
 * dono; senão, só o nome. Na lista e no menu, o link leva à consulta só para leitura como página (visão leitura, sem
 * check-out: editar continua pela ação de editar da lista dona). De dentro de uma ficha ou formulário (janela), abre a
 * mesma consulta na janela do Joomla (joomla-dialog); "Abrir como página" só aparece com `pagina`, o endereço que sai
 * da ficha de origem liberando o bloqueio dela (script janela.js do tpl_prometheus_admin). O componente dono continua
 * conferindo a permissão.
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

$leitura = 'index.php?option=' . $opcao . '&view=leitura&ficha=' . $displayData['ficha'] . '&id=' . $id;
$href    = htmlspecialchars(Route::_($displayData['pagina'] ?? $leitura, false), ENT_QUOTES, 'UTF-8');

if (empty($displayData['janela'])) {
    echo '<a href="' . $href . '">' . $nome . '</a>';

    return;
}

if ($app instanceof CMSWebApplicationInterface) {
    $app->getDocument()->getWebAssetManager()->useScript('joomla.dialog-autocreate');
}

$janela = json_encode([
    'popupType'  => 'iframe',
    'src'        => Route::_($leitura . '&tmpl=component', false),
    'textHeader' => $displayData['nome'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$comPagina = isset($displayData['pagina']) ? ' data-prometheus-pagina' : '';
?>
<a href="<?php echo $href; ?>" data-prometheus-abre-janela<?php echo $comPagina; ?>
    data-joomla-dialog="<?php echo htmlspecialchars($janela, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $nome; ?></a>
