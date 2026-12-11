<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta de um registro só para leitura (Joomla/Mvc/VisaoDeLeitura): todos os grupos de campos da ficha, travados,
 * em uma coluna, sem formulário que grave.
 *
 * @var array{form: \Joomla\CMS\Form\Form} $displayData
 */
$form = $displayData['form'];
?>
<div class="main-card p-3">
    <?php foreach (array_keys($form->getFieldsets()) as $conjunto) : ?>
        <?php echo $form->renderFieldset($conjunto); ?>
    <?php endforeach; ?>
</div>
