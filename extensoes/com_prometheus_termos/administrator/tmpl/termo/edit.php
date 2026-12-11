<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Ficha do termo: aba Dados com o formulário e o quadro "Registro" (situação, origem, quando foi criado e alterado), e
 * as abas que as outras extensões acrescentam.
 *
 * @var \Prometheus\Component\Termos\Administrator\View\Termo\HtmlView $this
 */
$item    = $this->item;
$acao    = 'index.php?option=com_prometheus_termos&view=termo&layout=edit&id=' . (int) $item->id;
$layouts = JPATH_ADMINISTRATOR . '/components/com_prometheus_termos/layouts';
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <div class="main-card">
        <?php echo HTMLHelper::_(
            'uitab.startTabSet',
            'fichaAbas',
            ['active' => 'dados', 'recall' => true, 'breakpoint' => 768]
        ); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', 'dados', Text::_('COM_PROMETHEUS_TERMOS_ABA_DADOS')); ?>
        <div class="row">
            <div class="col-12">
                <?php echo $this->form->renderFieldset('dados'); ?>
            </div>
            <?php if (!empty($item->id)) : ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h2 class="card-title h5"><?php echo Text::_('COM_PROMETHEUS_TERMOS_REGISTRO'); ?></h2>
                            <dl>
                                <dt><?php echo Dica::coluna('COM_PROMETHEUS_TERMOS_COLUNA_SITUACAO'); ?></dt>
                                <dd>
                                    <?php echo LayoutHelper::render(
                                        'situacao',
                                        ['situacao' => $item->situacao],
                                        $layouts
                                    ); ?>
                                </dd>
                                <dt><?php echo Dica::coluna('COM_PROMETHEUS_TERMOS_ORIGEM'); ?></dt>
                                <dd>
                                    <?php echo $item->origem === 'arquivo'
                                        ? Text::_('COM_PROMETHEUS_TERMOS_ORIGEM_ARQUIVO_VERSIONADO')
                                        : Text::_('COM_PROMETHEUS_TERMOS_ORIGEM_TELA'); ?>
                                </dd>
                                <dt><?php echo Dica::coluna('COM_PROMETHEUS_TERMOS_CRIADO_EM'); ?></dt>
                                <dd>
                                    <?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?>
                                </dd>
                                <dt><?php echo Dica::coluna('COM_PROMETHEUS_TERMOS_ALTERADO_EM'); ?></dt>
                                <dd>
                                    <?php echo HTMLHelper::_('date', $item->modified, Text::_('DATE_FORMAT_LC5')); ?>
                                </dd>
                            </dl>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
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
    <?php echo $this->form->renderControlFields(); ?>
</form>
