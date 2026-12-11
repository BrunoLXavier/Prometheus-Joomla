<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * As perguntas da versão em uso: no alto, fixo ao rolar, o progresso e o atalho para a primeira sem resposta; a
 * pergunta sem resposta fica tracejada; a ajuda da pergunta vem abaixo dela e a sigla da opção aparece como selo.
 *
 * @var \Prometheus\Component\Demandas\Administrator\View\Questionario\HtmlView $this
 */
$opcao = 'index.php?option=com_prometheus_demandas';
?>
<?php if ($this->versao === null) : ?>
    <div class="alert alert-info m-3"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_SEM_VERSAO_EM_USO'); ?></div>
    <?php return; ?>
<?php endif; ?>
<form action="<?php echo Route::_($opcao . '&view=questionario' . $this->destino()); ?>" method="post"
    name="adminForm" id="item-form" class="form-validate p-3" data-prometheus-questionario>
    <h1 class="h4">
        <?php echo Text::sprintf('COM_PROMETHEUS_DEMANDAS_QUESTIONARIO_TITULO', $this->versao->numero); ?>
    </h1>
    <div class="sticky-top bg-body border-bottom py-2 mb-3" data-prometheus-progresso>
        <strong data-prometheus-contagem></strong>
        <span class="small" data-prometheus-faltam></span>
        <a href="#" class="ms-1 d-none" data-prometheus-ir><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_IR'); ?></a>
        <progress class="w-100 mt-1" max="<?php echo \count($this->versao->perguntas); ?>" value="0"></progress>
    </div>
    <?php foreach (array_keys($this->versao->perguntas) as $i) : ?>
        <div class="card card-body mb-3" id="prometheus-pergunta-<?php echo $i + 1; ?>" tabindex="-1"
            data-prometheus-pergunta="<?php echo $i + 1; ?>">
            <?php echo $this->form->renderField('p' . $i, 'escolhas'); ?>
            <span class="badge bg-warning text-dark align-self-start" data-prometheus-sem-resposta>
                <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_SEM_RESPOSTA'); ?>
            </span>
        </div>
    <?php endforeach; ?>
    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary" name="task" value="questionario.revisar">
            <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_REVISAR_RESPOSTAS'); ?>
        </button>
    </div>
    <input type="hidden" name="versao" value="<?php echo (int) $this->versao->id; ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
