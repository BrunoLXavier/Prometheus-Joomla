<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * As áreas do colaborador (mockup "Ficha do colaborador", seção Áreas): o campo de subformulário do núcleo, com uma
 * linha por área (a área e se é a principal) que empilha no celular, e "Acrescentar área" no fim. Marcar uma como
 * principal desmarca as outras (areas.js); o servidor confere de novo.
 *
 * @var array{tmpl: \Joomla\CMS\Form\Form, forms: array<int, \Joomla\CMS\Form\Form>, min: int, max: int,
 *            name: string, fieldname: string} $displayData
 * @var \Joomla\CMS\Layout\FileLayout $this
 */
$app = Factory::getApplication();

if ($app instanceof CMSWebApplicationInterface) {
    $app->getDocument()->getWebAssetManager()->useScript('webcomponent.field-subform');
}

$campo = $displayData['fieldname'];
?>
<div class="subform-repeatable-wrapper subform-layout" data-prometheus-areas>
    <joomla-field-subform class="subform-repeatable" name="<?php echo htmlspecialchars($displayData['name']); ?>"
        button-add=".group-add" button-remove=".group-remove" button-move=""
        repeatable-element=".subform-repeatable-group" rows-container="[data-prometheus-linhas]"
        minimum="<?php echo (int) $displayData['min']; ?>" maximum="<?php echo (int) $displayData['max']; ?>">
        <div data-prometheus-linhas>
            <?php foreach ($displayData['forms'] as $k => $form) : ?>
                <?php echo $this->sublayout(
                    'linha',
                    ['form' => $form, 'basegroup' => $campo, 'group' => $campo . $k]
                ); ?>
            <?php endforeach; ?>
        </div>
        <button type="button" class="group-add btn btn-outline-secondary btn-sm mb-3">
            <span class="icon-plus" aria-hidden="true"></span>
            <?php echo Text::_('COM_PROMETHEUS_COLABORADORES_ACRESCENTAR_AREA'); ?>
        </button>
        <template class="subform-repeatable-template-section hidden"><?php
            echo trim($this->sublayout(
                'linha',
                ['form' => $displayData['tmpl'], 'basegroup' => $campo, 'group' => $campo . 'X']
            ));
            ?></template>
    </joomla-field-subform>
</div>
