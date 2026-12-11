<?php

// Override de layouts/joomla/searchtools/default/filters.php (Joomla 6.2.2): o filtro cujo rótulo tem a chave _DICA
// mostra o ícone ⓘ ao lado do campo (ADR 0016). O núcleo esconde o rótulo inteiro (visually-hidden), e o ⓘ que o
// override de renderlabel.php põe depois dele ficaria invisível e ainda receberia o foco: aqui o rótulo escondido sai
// sem o ícone, e o ícone vem visível. Os filtros do núcleo, sem a chave, ficam como estão. O resto é o original.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/** @var array{view: object} $displayData */
$filters = $displayData['view']->filterForm->getGroup('filter');
$app     = Factory::getApplication();

?>
<?php if ($filters) : ?>
    <?php foreach ($filters as $fieldName => $field) : ?>
        <?php if ($fieldName !== 'filter_search') : ?>
            <?php $dataShowOn = ''; ?>
            <?php if ($field->showon) : ?>
                <?php if ($app instanceof CMSWebApplicationInterface) {
                    $app->getDocument()->getWebAssetManager()->useScript('showon');
                } ?>
                <?php $dataShowOn = " data-showon='" . json_encode(
                    FormHelper::parseShowOnConditions($field->showon, $field->formControl, $field->group),
                    JSON_HEX_APOS | JSON_HEX_AMP
                ) . "'"; ?>
            <?php endif; ?>
            <?php $dica = Dica::html((string) $field->getAttribute('label')); ?>
            <div class="js-stools-field-filter"<?php echo $dataShowOn; ?>>
                <?php if ($dica === '') : ?>
                    <span class="visually-hidden"><?php echo $field->label; ?></span>
                    <?php echo $field->input; ?>
                <?php else : ?>
                    <label id="<?php echo $field->id; ?>-lbl" for="<?php echo $field->id; ?>" class="visually-hidden">
                        <?php echo Text::_((string) $field->getAttribute('label')); ?>
                    </label>
                    <div class="d-flex align-items-center gap-1">
                        <?php echo $field->input; ?><?php echo $dica; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
