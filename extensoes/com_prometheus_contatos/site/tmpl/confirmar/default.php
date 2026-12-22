<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Contatos\Site\View\Confirmar\HtmlView;

/** @var \Prometheus\Component\Contatos\Site\View\Confirmar\HtmlView $this */

HTMLHelper::_('behavior.formvalidator');

$acao   = Route::_('index.php?option=' . ContatosComponent::OPCAO, false);
$tarefa = ContatosComponent::TAREFA_DA_CONFIRMACAO;
$volta  = $this->volta;
$texto  = fn (string $chave): string => $this->escape(Text::_($chave));
?>
<div class="row justify-content-center">
    <div class="col-md-10 col-lg-7">
        <div class="card">
            <div class="card-body">
                <?php if ($this->situacao === HtmlView::CONFIRMADO) : ?>
                    <p class="mb-0"><?php echo $texto('COM_PROMETHEUS_CONTATOS_CONFIRMAR_PODE_FECHAR'); ?></p>
                <?php else : ?>
                    <h1 class="h3"><?php echo $texto('COM_PROMETHEUS_CONTATOS_CONFIRMAR_TITULO'); ?></h1>
                <?php endif; ?>
                <?php if ($this->situacao === HtmlView::NO_LIMITE) : ?>
                    <p class="text-muted">
                        <?php echo $this->escape(Text::sprintf('COM_PROMETHEUS_CONTATOS_CONFIRMAR_VOLTA', $volta)); ?>
                    </p>
                    <button type="button" class="btn btn-primary" disabled>
                        <?php echo $texto('COM_PROMETHEUS_CONTATOS_CONFIRMAR_BOTAO'); ?>
                    </button>
                <?php elseif ($this->situacao === HtmlView::NORMAL) : ?>
                    <p class="text-muted"><?php echo $texto('COM_PROMETHEUS_CONTATOS_CONFIRMAR_TEXTO'); ?></p>
                    <form action="<?php echo $this->escape($acao); ?>" method="post" class="form-validate">
                        <?php echo $this->form->renderField('email'); ?>
                        <?php echo $this->form->renderField('codigo'); ?>
                        <p class="text-muted small"><?php echo $texto('COM_PROMETHEUS_CONTATOS_CONFIRMAR_PRAZO'); ?></p>
                        <button type="submit" class="btn btn-primary">
                            <?php echo $texto('COM_PROMETHEUS_CONTATOS_CONFIRMAR_BOTAO'); ?>
                        </button>
                        <input type="hidden" name="task" value="<?php echo $this->escape($tarefa); ?>">
                        <?php echo HTMLHelper::_('form.token'); ?>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
