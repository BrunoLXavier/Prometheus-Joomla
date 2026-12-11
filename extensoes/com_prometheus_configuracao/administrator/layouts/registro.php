<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Quadro "Registro" da ficha: situação, proteção, quando foi criado e alterado, e onde é usado.
 *
 * @var array{view: \Prometheus\Component\Configuracao\Administrator\View\FichaDoCadastro} $displayData
 */
$visao = $displayData['view'];
$item  = $visao->item;
?>
<div class="card">
    <div class="card-body">
        <h2 class="card-title h5"><?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_REGISTRO'); ?></h2>
        <dl>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONFIGURACAO_COLUNA_SITUACAO'); ?></dt>
            <dd>
                <?php echo $item->situacao === 'ativo'
                    ? Text::_('COM_PROMETHEUS_CONFIGURACAO_SITUACAO_ATIVO')
                    : Text::_('COM_PROMETHEUS_CONFIGURACAO_SITUACAO_INATIVO'); ?>
            </dd>
            <?php if (!empty($item->protegido)) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONFIGURACAO_PROTEGIDO'); ?></dt>
                <dd><?php echo Text::_('COM_PROMETHEUS_CONFIGURACAO_PROTEGIDO_DESC'); ?></dd>
            <?php endif; ?>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONFIGURACAO_CRIADO_EM'); ?></dt>
            <dd><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?></dd>
            <?php if (!empty($item->modified)) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONFIGURACAO_ALTERADO_EM'); ?></dt>
                <dd><?php echo HTMLHelper::_('date', $item->modified, Text::_('DATE_FORMAT_LC5')); ?></dd>
            <?php endif; ?>
            <?php if ($visao->usos !== []) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_CONFIGURACAO_USADO_EM'); ?></dt>
                <?php foreach ($visao->usos as $uso) : ?>
                    <?php $texto = Text::sprintf(
                        'COM_PROMETHEUS_CONFIGURACAO_DEPENDENCIA',
                        $visao->escape($uso->descricao),
                        $uso->quantidade
                    ); ?>
                    <dd>
                        <?php if ($uso->link !== '') : ?>
                            <a href="<?php echo $visao->escape($uso->link); ?>"><?php echo $texto; ?></a>
                        <?php else : ?>
                            <?php echo $texto; ?>
                        <?php endif; ?>
                    </dd>
                <?php endforeach; ?>
            <?php endif; ?>
        </dl>
    </div>
</div>
