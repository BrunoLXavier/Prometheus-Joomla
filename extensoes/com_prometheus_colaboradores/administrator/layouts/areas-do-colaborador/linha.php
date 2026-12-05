<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * Uma área do colaborador: a área e se é a principal.
 *
 * @var array{form: \Joomla\CMS\Form\Form, basegroup: string, group: string} $displayData
 */
$form = $displayData['form'];
?>
<div class="subform-repeatable-group row align-items-end border-bottom mb-3"
    data-base-name="<?php echo htmlspecialchars($displayData['basegroup']); ?>"
    data-group="<?php echo htmlspecialchars($displayData['group']); ?>">
    <div class="col-12 col-md-7"><?php echo $form->renderField('area'); ?></div>
    <div class="col-12 col-md-4" data-prometheus-principal><?php echo $form->renderField('principal'); ?></div>
    <div class="col-12 col-md-1 mb-3 text-md-end">
        <button type="button" class="group-remove btn btn-outline-danger btn-sm"
            aria-label="<?php echo Text::_('COM_PROMETHEUS_COLABORADORES_TIRAR_AREA'); ?>">
            <span class="icon-minus" aria-hidden="true"></span>
        </button>
    </div>
</div>
