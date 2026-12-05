<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * As empresas do contato (mockup "Ficha do contato", seção Empresas): o campo de subformulário do núcleo, com uma linha
 * por empresa (empresa, cargo e a situação da empresa) que empilha no celular, e o botão "Vincular empresa" no fim.
 * Travado (ficha só leitura ou de outra pessoa), sem Vincular nem Desvincular.
 *
 * @var array{tmpl: \Joomla\CMS\Form\Form, forms: array<int, \Joomla\CMS\Form\Form>, min: int, max: int,
 *            name: string, fieldname: string, readonly: bool} $displayData
 * @var \Joomla\CMS\Layout\FileLayout $this
 */
$app = Factory::getApplication();

if ($app instanceof CMSWebApplicationInterface) {
    $app->getDocument()->getWebAssetManager()->useScript('webcomponent.field-subform');
}

$campo   = $displayData['fieldname'];
$travado = (bool) $displayData['readonly'];
?>
<div class="subform-repeatable-wrapper subform-layout">
    <joomla-field-subform class="subform-repeatable" name="<?php echo htmlspecialchars($displayData['name']); ?>"
        button-add=".group-add" button-remove=".group-remove" button-move=""
        repeatable-element=".subform-repeatable-group" rows-container="[data-prometheus-linhas]"
        minimum="<?php echo (int) $displayData['min']; ?>" maximum="<?php echo (int) $displayData['max']; ?>">
        <div data-prometheus-linhas>
            <?php foreach ($displayData['forms'] as $k => $form) : ?>
                <?php echo $this->sublayout(
                    'linha',
                    ['form' => $form, 'basegroup' => $campo, 'group' => $campo . $k, 'travado' => $travado]
                ); ?>
            <?php endforeach; ?>
        </div>
        <?php if (!$travado) : ?>
            <button type="button" class="group-add btn btn-outline-secondary btn-sm mb-3">
                <span class="icon-plus" aria-hidden="true"></span>
                <?php echo Text::_('COM_PROMETHEUS_CONTATOS_VINCULAR_EMPRESA'); ?>
            </button>
        <?php endif; ?>
        <template class="subform-repeatable-template-section hidden"><?php
            echo trim($this->sublayout(
                'linha',
                ['form' => $displayData['tmpl'], 'basegroup' => $campo, 'group' => $campo . 'X', 'travado' => false]
            ));
            ?></template>
    </joomla-field-subform>
</div>
