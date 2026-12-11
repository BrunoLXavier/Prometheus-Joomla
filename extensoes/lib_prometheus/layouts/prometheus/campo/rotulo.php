<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * Ícone ⓘ ao lado do rótulo (Joomla/Tela/Dica): o botão mostra o resumo ao passar o mouse, no foco e no toque, e o
 * resumo fecha no Esc (script dica.js do tpl_prometheus_admin, que também o posiciona). O "i" do ícone vem do CSS do
 * template. Sem link até a wiki (entrega 8): o nome do artigo, por ora o do campo, vai no title e no aria-label.
 * Os atributos data-* levam ="" porque o filtro das mensagens do Joomla tira o atributo sem valor (o ⓘ da recusa).
 *
 * @var array{rotulo: string, resumo: string, id: string} $displayData
 */
$id     = htmlspecialchars($displayData['id'], ENT_QUOTES, 'UTF-8');
$sobre  = htmlspecialchars(
    Text::sprintf('LIB_PROMETHEUS_DICA_SOBRE', strip_tags($displayData['rotulo'])),
    ENT_QUOTES,
    'UTF-8',
    false
);
$resumo = htmlspecialchars($displayData['resumo'], ENT_QUOTES, 'UTF-8', false);
?>
<span data-prometheus-dica="">
    <button type="button" data-prometheus-dica-botao="" title="<?php echo $sobre; ?>" aria-label="<?php echo $sobre; ?>"
        aria-describedby="<?php echo $id; ?>"></button>
    <span role="tooltip" id="<?php echo $id; ?>" data-prometheus-dica-resumo=""><?php echo $resumo; ?></span>
</span>
