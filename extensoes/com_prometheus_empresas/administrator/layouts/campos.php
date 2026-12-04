<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Campos da ficha em linhas, como no mockup: cada linha divide a largura entre os campos dela no computador e os
 * empilha no celular. Os campos ocultos do grupo vão junto, fora das linhas.
 *
 * @var array{form: \Joomla\CMS\Form\Form, linhas: list<list<string>>} $displayData
 */
$form = $displayData['form'];
?>
<?php foreach ($form->getFieldset('dados') as $campo) : ?>
    <?php if ($campo->getAttribute('type') === 'hidden') : ?>
        <?php echo $form->getInput((string) $campo->getAttribute('name')); ?>
    <?php endif; ?>
<?php endforeach; ?>
<?php foreach ($displayData['linhas'] as $linha) : ?>
    <div class="row">
        <?php foreach ($linha as $nome) : ?>
            <div class="col-12 col-md"><?php echo $form->renderField($nome); ?></div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
