<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Prévia da importação: o que entra, o que ganha sinônimo e quantos termos do cadastro ficam como estão. Aplicar grava;
 * Cancelar descarta a prévia. Os textos vêm do arquivo enviado e saem escapados.
 *
 * @var \Prometheus\Component\Termos\Administrator\View\Importacao\HtmlView $this
 */
$previa = (array) $this->previa;
$acao   = Route::_('index.php?option=com_prometheus_termos&view=importacao');
$vazia  = $previa['novos'] === [] && $previa['sinonimos'] === [];
?>
<div class="alert alert-info">
    <?php echo Text::sprintf(
        'COM_PROMETHEUS_TERMOS_PREVIA_RESUMO',
        Text::plural('COM_PROMETHEUS_TERMOS_N_TERMOS_NOVOS', \count($previa['novos'])),
        Text::plural('COM_PROMETHEUS_TERMOS_N_TERMOS_GANHAM', \count($previa['sinonimos'])),
        Text::plural('COM_PROMETHEUS_TERMOS_N_TERMOS_MANTIDOS', (int) $previa['mantidos'])
    ); ?>
</div>
<?php if ($previa['novos'] !== []) : ?>
    <h3 class="h5"><?php echo Text::_('COM_PROMETHEUS_TERMOS_PREVIA_NOVOS'); ?></h3>
    <ul class="text-break">
        <?php foreach ($previa['novos'] as $codigo => $termo) : ?>
            <li><?php echo $this->escape($termo); ?> <code><?php echo $this->escape((string) $codigo); ?></code></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($previa['sinonimos'] !== []) : ?>
    <h3 class="h5"><?php echo Text::_('COM_PROMETHEUS_TERMOS_PREVIA_SINONIMOS'); ?></h3>
    <ul class="text-break">
        <?php foreach ($previa['sinonimos'] as $codigo => $sinonimos) : ?>
            <li>
                <code><?php echo $this->escape((string) $codigo); ?></code> <?php echo $this->escape($sinonimos); ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<form action="<?php echo $acao; ?>" method="post" name="formAplicar" id="formAplicar" class="d-flex flex-wrap gap-2">
    <?php if (!$vazia) : ?>
        <button class="btn btn-primary" type="submit" name="task" value="importacao.aplicar">
            <span class="icon-check" aria-hidden="true"></span>
            <?php echo Text::_('COM_PROMETHEUS_TERMOS_APLICAR_IMPORTACAO'); ?>
        </button>
    <?php endif; ?>
    <button class="btn btn-secondary" type="submit" name="task" value="importacao.cancelar">
        <?php echo Text::_('JCANCEL'); ?>
    </button>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
