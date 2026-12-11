<?php

// Override de layouts/joomla/form/renderlabel.php (Joomla 6.2.2): depois do rótulo, o ícone ⓘ com o resumo do campo
// (ADR 0016), quando a chave do rótulo tem a chave _DICA ou o campo traz a do resumo no atributo dica
// (Dica::doCampo()); os campos do núcleo, sem elas, ficam como estão. O ícone fica fora do <label> para o clique nele
// não pôr o foco no campo. O resto é o original, com as variáveis lidas sem extract() e a abertura do rótulo no
// padrão de código do Prometheus.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * @var array{text: string, for: string, required: bool, classes: array<int, string>, field?: mixed} $displayData
 */
$text     = $displayData['text'];
$for      = $displayData['for'];
$required = $displayData['required'];
$field    = $displayData['field'] ?? null;
$classes  = array_filter((array) $displayData['classes']);
$id       = $for . '-lbl';

$isGroupedField = $field instanceof \Joomla\CMS\Form\Field\RadioField
    || $field instanceof \Joomla\CMS\Form\Field\CheckboxesField;

$tag  = $isGroupedField ? 'span' : 'label';
$dica = $field instanceof \Joomla\CMS\Form\FormField ? Dica::doCampo($field) : '';

if ($required) {
    $classes[] = 'required';
}

?>
<<?php echo $tag; ?> id="<?php echo $id; ?>"<?php echo $isGroupedField ? '' : ' for="' . $for . '"'; ?><?php
echo empty($classes) ? '' : ' class="' . implode(' ', $classes) . '"'; ?>>
    <?php echo $text; ?><?php if ($required) :
        ?><span class="star" aria-hidden="true">&#160;*</span><?php
    endif; ?>
</<?php echo $tag; ?>><?php echo $dica; ?>
