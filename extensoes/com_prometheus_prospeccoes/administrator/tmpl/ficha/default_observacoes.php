<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * As Observações da prospecção em status final (RN-72, decisão 6C): a seção que ainda se edita, abaixo do encerramento
 * ou do quadro da Aceita.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$observacoes = trim((string) $this->item->observacoes);
$titulo      = Text::_('COM_PROMETHEUS_PROSPECCOES_SECAO_OBSERVACOES');
?>
<section class="card" aria-labelledby="prometheus-observacoes">
    <div class="card-body">
        <h2 class="h5 d-flex flex-wrap align-items-center gap-2" id="prometheus-observacoes">
            <span class="flex-fill"><?php echo $titulo; ?></span>
            <?php if ($this->edita) : ?>
                <button type="button" class="btn btn-sm btn-secondary"
                    <?php echo $this->janela($this->secao('observacoes'), $titulo); ?>>
                    <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_EDITAR'); ?>
                </button>
            <?php endif; ?>
        </h2>
        <p class="mb-0 text-break">
            <?php echo $observacoes === '' ? Text::_('COM_PROMETHEUS_PROSPECCOES_SEM_OBSERVACOES')
                : nl2br($this->escape($observacoes)); ?>
        </p>
    </div>
</section>
