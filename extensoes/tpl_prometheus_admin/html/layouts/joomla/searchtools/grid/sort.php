<?php

// Override de layouts/joomla/searchtools/grid/sort.php (Joomla 6.2.2): depois do link que ordena a coluna, o ícone ⓘ
// com o resumo da coluna (ADR 0016), quando o título tem a chave _DICA; as colunas do núcleo, sem ela, ficam como
// estão. O ícone fica fora do link, que não pode conter outro controle. O resto é o original.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/** @var \stdClass $displayData */
$data = $displayData;
$icon = 'icon-sort';
$sort = '';
$caption = '';
$selected = '';
$id = '';

if ($data->order === $data->selected) :
    $icon = $data->orderIcon;
    $sort = $data->direction === 'asc' ? 'descending' : 'ascending';
    $heading = !empty($data->title) ? Text::_($data->title) : Text::_('JGRID_HEADING_ORDERING');
    // Na cópia, as duas chaves por extenso: o verificar-idiomas.php confere cada chave usada.
    $caption = Text::sprintf(
        $data->direction === 'asc' ? 'JGRID_HEADING_CAPTION_DESC' : 'JGRID_HEADING_CAPTION_ASC',
        $heading
    );
    $selected = ' selected';
    $id = 'id="sorted"';
endif;

Factory::getDocument()->getWebAssetManager()->useScript('list-view');
?>

<a href="#" class="js-stools-column-order<?php echo $selected; ?> js-stools-button-sort"
    <?php echo $id; ?>
    data-order="<?php echo $data->order; ?>"
    data-direction="<?php echo strtoupper($data->direction); ?>"
    data-caption="<?php echo $caption; ?>"
    <?php if (!empty($sort)) : ?>
        data-sort="<?php echo $sort; ?>"
    <?php endif; ?>>
    <?php // The following statement has been concatenated purposely to remove whitespace. ?>
    <?php // Please leave as is. ?>
    <?php if (!empty($data->title)) :
        ?><span><?php echo Text::_($data->title); ?></span><?php
    endif; ?><span
        class="ms-1 <?php echo $icon; ?>"
        aria-hidden="true"></span>
    <span class="visually-hidden">
        <?php echo Text::_('JGLOBAL_SORT_BY'); ?>
        <?php echo (!empty($data->title)) ? Text::_($data->title) : Text::_('JGRID_HEADING_ORDERING'); ?>
    </span>
</a><?php echo Dica::html((string) $data->title); ?>
