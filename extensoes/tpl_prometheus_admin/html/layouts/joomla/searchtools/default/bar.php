<?php

// Override de layouts/joomla/searchtools/default/bar.php (Joomla 6.2.2): a busca cujo rótulo tem a chave _DICA mostra
// o ícone ⓘ ao lado do campo (ADR 0016), pelo mesmo motivo do override de filters.php: o núcleo esconde o rótulo, e o
// ⓘ que o renderlabel.php põe nele ficaria invisível e focável. O resto é o original.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/** @var array{view: object, options?: mixed} $displayData */
$options = $displayData['options'] ?? [];
$options = $options instanceof Registry ? $options : new Registry(\is_array($options) ? $options : []);

$filterButton = $options->get('filterButton', true);
$searchButton = $options->get('searchButton', true);

$filters = $displayData['view']->filterForm->getGroup('filter');

if (empty($filters['filter_search']) || !$searchButton) {
    return;
}

$busca = $filters['filter_search'];
$dica  = Dica::html((string) $busca->getAttribute('label'));
?>

<div class="filter-search-bar btn-group">
    <div class="input-group">
        <?php if ($dica === '') : ?>
            <span class="filter-search-bar__label visually-hidden">
                <?php echo $busca->label; ?>
            </span>
        <?php else : ?>
            <label id="<?php echo $busca->id; ?>-lbl" for="<?php echo $busca->id; ?>" class="visually-hidden">
                <?php echo Text::_((string) $busca->getAttribute('label')); ?>
            </label>
        <?php endif; ?>
        <?php echo $busca->input; ?>
        <?php if ($busca->description) : ?>
        <div role="tooltip" id="<?php echo ($busca->id ?: $busca->name) . '-desc'; ?>"
            class="filter-search-bar__description">
            <?php echo htmlspecialchars(Text::_($busca->description), ENT_COMPAT, 'UTF-8'); ?>
        </div>
        <?php endif; ?>
        <button type="submit" class="filter-search-bar__button btn btn-primary"
            aria-label="<?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?>">
            <span class="filter-search-bar__button-icon icon-search" aria-hidden="true"></span>
        </button>
    </div>
</div>
<?php echo $dica; ?>
<div class="filter-search-actions btn-group">
    <?php if ($filterButton) : ?>
        <button type="button" class="filter-search-actions__button btn btn-primary js-stools-btn-filter">
            <?php echo Text::_('JFILTER_OPTIONS'); ?>
            <span class="icon-angle-down" aria-hidden="true"></span>
        </button>
    <?php endif; ?>
    <button type="button" class="filter-search-actions__button btn btn-primary js-stools-btn-clear">
        <?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?>
    </button>
</div>
