<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/**
 * Ficha comum dos cadastros: aba Dados com o formulário e o quadro "Registro" (situação, proteção, quem criou e
 * alterou, onde é usado), e as abas que as outras extensões acrescentam.
 *
 * @var array{view: \Prometheus\Component\Configuracao\Administrator\View\FichaDoCadastro, ficha: string} $displayData
 */
$visao = $displayData['view'];
$item  = $visao->item;
$acao  = 'index.php?option=com_prometheus_configuracao&view=' . $displayData['ficha'] . '&layout=edit&id='
    . (int) $item->id;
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
            Text::_('COM_PROMETHEUS_CONFIGURACAO_ABA_DADOS')
        ); ?>
        <div class="row">
            <div class="col-lg-9">
                <?php echo $visao->form->renderFieldset('dados'); ?>
            </div>
            <?php if (!empty($item->id)) : ?>
                <div class="col-lg-3">
                    <?php echo LayoutHelper::render('registro', ['view' => $visao], __DIR__); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php foreach ($visao->abas as $aba) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba->chave, Text::_($aba->titulo)); ?>
            <?php // O addTab escapa o título; a chave só aceita [a-z0-9_] e o HTML vem escapado pela extensão dona. ?>
            <?php echo $aba->html; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>
    <?php echo $visao->form->renderControlFields(); ?>
</form>
