<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

/**
 * Uma empresa do contato: a empresa (busca), o cargo nela e, na ligação já gravada, a situação da empresa.
 *
 * @var array{form: \Joomla\CMS\Form\Form, basegroup: string, group: string, travado: bool} $displayData
 */
$form     = $displayData['form'];
$empresa  = (int) $form->getValue('empresa_id');
$servico  = $empresa > 0 ? Factory::getApplication()->bootComponent('com_prometheus_empresas') : null;
$situacao = $servico instanceof EmpresasService ? ($servico->empresa($empresa)['situacao'] ?? null) : null;
?>
<div class="subform-repeatable-group row align-items-end border-bottom mb-3"
    data-base-name="<?php echo htmlspecialchars($displayData['basegroup']); ?>"
    data-group="<?php echo htmlspecialchars($displayData['group']); ?>">
    <div class="col-12 col-md-6"><?php echo $form->renderField('empresa_id'); ?></div>
    <div class="col-12 col-md-4"><?php echo $form->renderField('cargo'); ?></div>
    <div class="col-12 col-md-2 mb-3">
        <?php if ($situacao !== null) : ?>
            <span class="badge <?php echo $situacao === 'ativo' ? 'bg-success' : 'bg-secondary'; ?>">
                <?php echo Text::_($situacao === 'ativo'
                    ? 'COM_PROMETHEUS_CONTATOS_SITUACAO_ATIVO'
                    : 'COM_PROMETHEUS_CONTATOS_SITUACAO_INATIVO'); ?>
            </span>
        <?php endif; ?>
        <?php if (!$displayData['travado']) : ?>
            <button type="button" class="group-remove btn btn-outline-danger btn-sm"
                aria-label="<?php echo Text::_('COM_PROMETHEUS_CONTATOS_DESVINCULAR_EMPRESA'); ?>">
                <span class="icon-minus" aria-hidden="true"></span>
            </button>
        <?php endif; ?>
    </div>
</div>
