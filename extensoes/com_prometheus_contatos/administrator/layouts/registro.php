<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Quadro "Registro" da ficha do contato: situação, quando e por quem foi criado, no inativo quando e por quem foi
 * inativado (a última alteração gravada, decisão 1B) e, no anonimizado, quando foi anonimizado; "Citado em" fica para
 * as prospecções (entrega 3).
 *
 * @var array{view: \Prometheus\Component\Contatos\Administrator\View\Contato\HtmlView} $displayData
 */
$visao    = $displayData['view'];
$item     = $visao->item;
$criou    = $visao->nomeDoUsuario((int) $item->created_by);
$inativou = $visao->nomeDoUsuario((int) $item->modified_by);
?>
<div class="card">
    <div class="card-body">
        <h2 class="card-title h5"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_REGISTRO'); ?></h2>
        <dl>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_COLUNA_SITUACAO'); ?></dt>
            <dd><?php echo LayoutHelper::render('situacao', ['situacao' => (string) $item->situacao], __DIR__); ?></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_CRIADO_EM'); ?></dt>
            <dd>
                <?php echo DataNaTela::comHora($item->created); ?>
                <?php if ($criou !== null) : ?>
                    <?php echo Text::sprintf('COM_PROMETHEUS_CONTATOS_POR', $visao->escape($criou)); ?>
                <?php endif; ?>
            </dd>
            <?php if ($visao->inativo) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_INATIVADO_EM'); ?></dt>
                <dd>
                    <?php echo DataNaTela::comHora($item->modified); ?>
                    <?php if ($inativou !== null) : ?>
                        <?php echo Text::sprintf('COM_PROMETHEUS_CONTATOS_POR', $visao->escape($inativou)); ?>
                    <?php endif; ?>
                </dd>
            <?php endif; ?>
            <?php if ($visao->anonimizado()) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_ANONIMIZADO_EM'); ?></dt>
                <dd><?php echo DataNaTela::comHora($item->anonimizado); ?></dd>
            <?php else : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_CITADO_EM'); ?></dt>
                <dd><?php echo Text::_('COM_PROMETHEUS_CONTATOS_NENHUMA_PROSPECCAO'); ?></dd>
            <?php endif; ?>
        </dl>
    </div>
</div>
