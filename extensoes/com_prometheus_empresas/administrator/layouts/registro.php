<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Quadro "Registro" da ficha: a pílula da situação, empresa nova (RN-25, só na empresa), quando e por quem foi criado e
 * alterado; no inativo, a última alteração é a inativação (decisão 1B).
 *
 * @var array{view: \Prometheus\Component\Empresas\Administrator\View\FichaDoCadastro,
 *            empresaNova?: array{nova: bool, contrato: string|null, anos: int}|null, recusa?: string} $displayData
 */
$visao  = $displayData['view'];
$item   = $visao->item;
$nova   = $displayData['empresaNova'] ?? null;
$criou  = $visao->nomeDoUsuario((int) $item->created_by);
$mudou  = $visao->nomeDoUsuario((int) $item->modified_by);
?>
<div class="card">
    <div class="card-body">
        <h2 class="card-title h5"><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_REGISTRO'); ?></h2>
        <dl>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_COLUNA_SITUACAO'); ?></dt>
            <dd><?php echo LayoutHelper::render('situacao', ['situacao' => (string) $item->situacao], __DIR__); ?></dd>
            <?php if (\array_key_exists('empresaNova', $displayData)) : ?>
                <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_EMPRESA_NOVA_ROTULO'); ?></dt>
                <dd>
                    <?php if (($displayData['recusa'] ?? '') !== '') : ?>
                        <?php echo htmlspecialchars($displayData['recusa'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php elseif ($nova === null) : ?>
                        <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_EMPRESA_NOVA_SEM_PARAMETRO'); ?>
                    <?php elseif ($nova['nova']) : ?>
                        <?php echo Text::sprintf('COM_PROMETHEUS_EMPRESAS_EMPRESA_NOVA_SIM', $nova['anos']); ?>
                    <?php elseif ($nova['contrato'] === null) : ?>
                        <?php echo Text::sprintf('COM_PROMETHEUS_EMPRESAS_EMPRESA_NOVA_NAO_ACEITA', $nova['anos']); ?>
                    <?php else : ?>
                        <?php echo Text::sprintf(
                            'COM_PROMETHEUS_EMPRESAS_EMPRESA_NOVA_NAO',
                            HTMLHelper::_('date', (string) $nova['contrato'], Text::_('DATE_FORMAT_LC4'), null),
                            $nova['anos']
                        ); ?>
                    <?php endif; ?>
                </dd>
            <?php endif; ?>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CRIADO_EM'); ?></dt>
            <dd>
                <?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?>
                <?php if ($criou !== null) : ?>
                    <?php echo Text::sprintf('COM_PROMETHEUS_EMPRESAS_POR', $visao->escape($criou)); ?>
                <?php endif; ?>
            </dd>
            <?php if (!empty($item->modified) && $item->modified !== $item->created) : ?>
                <dt>
                    <?php echo Text::_($visao->inativo
                        ? $visao::ROTULO_INATIVADO
                        : 'COM_PROMETHEUS_EMPRESAS_ALTERADO_EM'); ?>
                </dt>
                <dd>
                    <?php echo HTMLHelper::_('date', $item->modified, Text::_('DATE_FORMAT_LC5')); ?>
                    <?php if ($mudou !== null) : ?>
                        <?php echo Text::sprintf('COM_PROMETHEUS_EMPRESAS_POR', $visao->escape($mudou)); ?>
                    <?php endif; ?>
                </dd>
            <?php endif; ?>
        </dl>
    </div>
</div>
