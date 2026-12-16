<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * Um parceiro de PD&I: a empresa (campo de relação com o cadastro das Empresas), o tipo (domínio tipo_parceiro_pdi) e
 * o repasse em dinheiro, com "Tirar" fora do modo travado.
 *
 * @var array{form: \Joomla\CMS\Form\Form, basegroup: string, group: string, travado: bool} $displayData
 */
$form = $displayData['form'];
?>
<div class="subform-repeatable-group row align-items-end border-bottom mb-3"
    data-base-name="<?php echo htmlspecialchars($displayData['basegroup']); ?>"
    data-group="<?php echo htmlspecialchars($displayData['group']); ?>">
    <div class="col-12"><?php echo $form->renderField('empresa_id'); ?></div>
    <div class="col-12 col-lg-4"><?php echo $form->renderField('tipo'); ?></div>
    <div class="col-12 col-lg-6"><?php echo $form->renderField('repasse'); ?></div>
    <div class="col-12 col-lg-2 mb-3">
        <?php if (!$displayData['travado']) : ?>
            <button type="button" class="group-remove btn btn-outline-danger btn-sm">
                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_TIRAR_PARCEIRO'); ?>
            </button>
        <?php endif; ?>
    </div>
</div>
