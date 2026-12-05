<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

/**
 * Ficha do contato (mockup "Ficha do contato"): aba Dados em duas colunas (empilhadas no celular), com o aviso da RN-51
 * e as empresas; o quadro "Registro"; as abas das outras extensões (Histórico). O inativo, só para leitura, tem no
 * alto o aviso de quem o inativou, quando e por quê (decisão 1B).
 *
 * @var \Prometheus\Component\Contatos\Administrator\View\Contato\HtmlView $this
 */
$form    = $this->form;
$item    = $this->item;
$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_contatos/layouts';
$acao    = 'index.php?option=com_prometheus_contatos&view=contato&layout=edit&id=' . (int) $item->id;
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <?php if ($this->soLeitura) : ?>
        <div class="alert alert-info" role="status"><?php echo $this->avisoDoInativo(); ?></div>
    <?php endif; ?>
    <div class="main-card">
        <?php echo HTMLHelper::_(
            'uitab.startTabSet',
            'fichaAbas',
            ['active' => 'dados', 'recall' => true, 'breakpoint' => 768]
        ); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', 'dados', Text::_('COM_PROMETHEUS_CONTATOS_ABA_DADOS')); ?>
        <div class="row">
            <div class="col-12 col-lg-8">
                <?php echo $form->getInput('id'); ?>
                <?php echo $form->renderField('nome'); ?>
                <div class="row">
                    <div class="col-12 col-md"><?php echo $form->renderField('email'); ?></div>
                    <div class="col-12 col-md"><?php echo $form->renderField('telefone'); ?></div>
                    <div class="col-12 col-md"><?php echo $form->renderField('finalidade'); ?></div>
                </div>
                <div class="alert alert-warning" role="note">
                    <?php echo Text::_('COM_PROMETHEUS_CONTATOS_AVISO_RN51'); ?>
                </div>
                <h2 class="h5"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_EMPRESAS_LABEL'); ?></h2>
                <?php echo $form->getInput('empresas'); ?>
                <?php echo $form->renderField('observacoes'); ?>
            </div>
            <div class="col-12 col-lg-4">
                <?php if (!empty($item->id)) : ?>
                    <?php echo LayoutHelper::render('registro', ['view' => $this], $layouts); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php foreach ($this->abas as $aba) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba->chave, Text::_($aba->titulo)); ?>
            <?php // O addTab escapa o título; a chave só aceita [a-z0-9_] e o HTML vem escapado pela extensão dona. ?>
            <?php echo $aba->html; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>
    <?php if ($this->comMotivo) : ?>
        <?php // Inativar, Reativar e Anonimizar da ficha mandam este registro como o cid[] marcado da lista. ?>
        <span data-prometheus-nome="<?php echo $this->escape((string) $item->nome); ?>">
            <input type="hidden" name="cid[]" value="<?php echo (int) $item->id; ?>">
        </span>
    <?php endif; ?>
    <?php echo $form->renderControlFields(); ?>
</form>
<?php if ($this->comMotivo) : ?>
    <?php echo DialogoDeMotivo::html(
        ['anonimizar' => 'COM_PROMETHEUS_CONTATOS_ANONIMIZAR'],
        Text::_('COM_PROMETHEUS_CONTATOS_AVISO_MOTIVO_SEM_DADO_PESSOAL')
    ); ?>
<?php endif; ?>
