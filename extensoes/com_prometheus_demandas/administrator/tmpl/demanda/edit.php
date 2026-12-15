<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Joomla\CMS\Router\Route;

/**
 * Registrar demanda: a porta, a data do contato, a empresa (com o bloco das prospecções da mesma raiz), a anterior
 * (só na reativação), a descrição, as pessoas e o questionário; ao lado, o que acontece ao registrar.
 *
 * @var \Prometheus\Component\Demandas\Administrator\View\Demanda\HtmlView $this
 */
$opcao        = 'index.php?option=com_prometheus_demandas';
$questionario = json_encode([
    'popupType'  => 'iframe',
    'src'        => Route::_($opcao . '&view=questionario&registro=1&tmpl=component', false),
    'textHeader' => Text::_('COM_PROMETHEUS_DEMANDAS_QUESTIONARIO'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$respondido   = (string) $this->form->getValue('respostas') !== '';
?>
<form action="<?php echo Route::_($opcao . '&view=demanda&layout=edit'); ?>" method="post" name="adminForm"
    id="item-form" class="form-validate" data-prometheus-registrar data-prometheus-reativacao="porta_4"
    data-prometheus-anteriores="<?php echo $this->escape(Route::_($this->anteriores, false)); ?>">
    <div class="row">
        <div class="col-lg-8">
            <div class="main-card p-3">
                <?php echo $this->form->renderField('porta_entrada'); ?>
                <?php echo $this->form->renderField('data_contato'); ?>
                <?php echo $this->form->renderField('empresa_id'); ?>
                <div class="card mb-3" data-prometheus-bloco-empresa hidden>
                    <div class="card-body">
                        <dl class="row mb-2">
                            <dt class="col-sm-4"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_UF'); ?></dt>
                            <dd class="col-sm-8" data-prometheus-uf></dd>
                            <dt class="col-sm-4"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_PORTE'); ?></dt>
                            <dd class="col-sm-8" data-prometheus-porte></dd>
                            <dt class="col-sm-4">
                                <?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_EMPRESA_NOVA'); ?>
                            </dt>
                            <dd class="col-sm-8" data-prometheus-empresa-nova></dd>
                        </dl>
                        <h2 class="h6"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_DA_MESMA_RAIZ'); ?></h2>
                        <p class="small mb-0" data-prometheus-sem-anteriores>
                            <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_SEM_ANTERIORES'); ?>
                        </p>
                        <ul class="mb-0" data-prometheus-anteriores></ul>
                    </div>
                </div>
                <?php if ($this->form->getField('lider_id')) : ?>
                    <?php echo $this->form->renderField('lider_id'); ?>
                <?php endif; ?>
                <?php echo $this->form->renderField('prospeccao_anterior_id'); ?>
                <?php echo $this->form->renderField('descricao'); ?>
                <h2 class="h5" id="prometheus-pessoas">
                    <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_BLOCO_PESSOAS'); ?>
                </h2>
                <?php echo $this->form->renderField('pessoas'); ?>
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_QUESTIONARIO'); ?></h2>
                        <p class="small"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_QUESTIONARIO_OPCIONAL'); ?></p>
                        <p class="text-success" data-prometheus-respondido <?php echo $respondido ? '' : 'hidden'; ?>>
                            <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_RESPONDIDO'); ?>
                            <strong data-prometheus-resumo></strong>
                        </p>
                        <button type="button" class="btn btn-secondary"
                            data-joomla-dialog="<?php echo $this->escape($questionario); ?>" data-close-on-message>
                            <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_RESPONDER_QUESTIONARIO'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <aside class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h2 class="h6"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_AO_REGISTRAR'); ?></h2>
                    <dl class="mb-0">
                        <dt><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_STATUS'); ?></dt>
                        <dd><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_STATUS_TRIAGEM'); ?></dd>
                        <dt><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_LIDER'); ?></dt>
                        <dd>
                            <?php echo $this->lider === ''
                                ? Text::_('COM_PROMETHEUS_DEMANDAS_SEM_COLABORADOR')
                                : Text::sprintf('COM_PROMETHEUS_DEMANDAS_LIDER_VOCE', $this->escape($this->lider)); ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </aside>
    </div>
    <?php echo $this->form->getInput('respostas'); ?>
    <?php echo $this->form->renderControlFields(); ?>
</form>
