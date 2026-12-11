<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Quadro "Registro" da ficha do colaborador: situação, a carga contra os limites (— até a entrega 3) e quando e por
 * quem foi criado.
 *
 * @var array{view: \Prometheus\Component\Colaboradores\Administrator\View\Colaborador\HtmlView} $displayData
 */
$visao = $displayData['view'];
$item  = $visao->item;
$novo  = empty($item->id);
$criou = $novo ? null : $visao->nomeDoUsuario((int) $item->created_by);
?>
<div class="card">
    <div class="card-body">
        <h2 class="card-title h5"><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_REGISTRO'); ?></h2>
        <dl>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_SITUACAO'); ?></dt>
            <dd>
                <?php echo LayoutHelper::render('situacao', ['situacao' => $item->situacao ?: 'ativo'], __DIR__); ?>
            </dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_PROSPECCOES'); ?></dt>
            <dd><?php echo $visao->escape($visao->carga['conducao']); ?></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_COLUNA_PROJETOS'); ?></dt>
            <dd><?php echo $visao->escape($visao->carga['execucao']); ?></dd>
            <?php if (!$novo) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_COLABORADORES_CRIADO_EM'); ?></dt>
                <dd>
                    <?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?>
                    <?php if ($criou !== null) : ?>
                        <?php echo Text::sprintf('COM_PROMETHEUS_COLABORADORES_POR', $visao->escape($criou)); ?>
                    <?php endif; ?>
                </dd>
            <?php endif; ?>
        </dl>
    </div>
</div>
