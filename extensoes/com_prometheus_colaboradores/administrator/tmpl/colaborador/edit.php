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
 * Ficha do colaborador (mockup "Ficha do colaborador" e "Ficha: carga e filas"): aba "Dados e perfil" em duas colunas
 * (empilhadas no celular), com o quadro "Registro"; aba "Carga e filas", só leitura; as abas das outras extensões
 * (Histórico).
 *
 * @var \Prometheus\Component\Colaboradores\Administrator\View\Colaborador\HtmlView $this
 */
$form    = $this->form;
$item    = $this->item;
$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_colaboradores/layouts';
$acao    = 'index.php?option=com_prometheus_colaboradores&view=colaborador&layout=edit&id=' . (int) $item->id;
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <div class="main-card">
        <?php echo HTMLHelper::_(
            'uitab.startTabSet',
            'fichaAbas',
            ['active' => 'dados', 'recall' => true, 'breakpoint' => 768]
        ); ?>

        <?php echo HTMLHelper::_(
            'uitab.addTab',
            'fichaAbas',
            'dados',
            Text::_('COM_PROMETHEUS_COLABORADORES_ABA_DADOS')
        ); ?>
        <div class="row">
            <div class="col-12 col-lg-8">
                <?php echo $form->getInput('id'); ?>
                <div class="row">
                    <div class="col-12 col-md"><?php echo $form->renderField('usuario_id'); ?></div>
                    <div class="col-12 col-md"><?php echo $form->renderField('nome'); ?></div>
                    <div class="col-12 col-md"><?php echo $form->renderField('cargo'); ?></div>
                </div>
                <div class="row">
                    <div class="col-12 col-md"><?php echo $form->renderField('trilha'); ?></div>
                    <div class="col-12 col-md"><?php echo $form->renderField('apto_conduzir'); ?></div>
                    <div class="col-12 col-md"><?php echo $form->renderField('apto_executar'); ?></div>
                </div>
                <h2 class="h5"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_CAMPO_AREAS_LABEL'); ?></h2>
                <p class="small text-body-secondary">
                    <?php echo Text::_('COM_PROMETHEUS_COLABORADORES_AREAS_AJUDA'); ?>
                </p>
                <?php echo $form->getInput('areas'); ?>
                <?php echo $form->renderField('formacao'); ?>
                <?php echo $form->renderField('competencias'); ?>
                <?php echo $form->renderField('setores'); ?>
            </div>
            <div class="col-12 col-lg-4">
                <?php echo LayoutHelper::render('registro', ['view' => $this], $layouts); ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php if (!empty($item->id)) : ?>
            <?php echo HTMLHelper::_(
                'uitab.addTab',
                'fichaAbas',
                'carga',
                Text::_('COM_PROMETHEUS_COLABORADORES_ABA_CARGA')
            ); ?>
            <?php echo LayoutHelper::render('carga-e-filas', ['view' => $this], $layouts); ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endif; ?>

        <?php foreach ($this->abas as $aba) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba->chave, Text::_($aba->titulo)); ?>
            <?php // O addTab escapa o título; a chave só aceita [a-z0-9_] e o HTML vem escapado pela extensão dona. ?>
            <?php echo $aba->html; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>
    <?php if ($this->comMotivo) : ?>
        <?php // O Inativar da ficha manda este registro como o cid[] marcado da lista. ?>
        <span data-prometheus-nome="<?php echo $this->escape((string) $item->nome); ?>">
            <input type="hidden" name="cid[]" value="<?php echo (int) $item->id; ?>">
        </span>
    <?php endif; ?>
    <?php echo $form->renderControlFields(); ?>
</form>
<?php if ($this->comMotivo) : ?>
    <?php echo DialogoDeMotivo::html(); ?>
<?php endif; ?>
