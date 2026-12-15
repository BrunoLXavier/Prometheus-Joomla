<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * A prospecção encerrada (RN-72, mockup "Ficha encerrada"): no lugar do quadro, quando e como se encerrou, a decisão
 * da Coordenação, se houve, e o que ainda se faz; depois, as Observações, a única seção que se edita (decisão 6C).
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$decisao     = Rotulos::valor('decisao_coordenacao', (string) $this->item->decisao_aderencia);
$observacoes = trim((string) $this->item->observacoes);
$titulo      = Text::_('COM_PROMETHEUS_PROSPECCOES_SECAO_OBSERVACOES');
?>
<section class="card mb-3" aria-labelledby="prometheus-encerrada">
    <div class="card-body">
        <h2 class="h5" id="prometheus-encerrada">
            <?php echo Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_ENCERRADA_EM',
                $this->escape($this->desde()),
                $this->escape(Rotulos::status($this->prospeccao['status']))
            ); ?>
            <?php echo Dica::html('COM_PROMETHEUS_PROSPECCOES_ENCERRADA'); ?>
        </h2>
        <?php if ($decisao !== '') : ?>
            <p class="mb-1">
                <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_ENCERRADA_DECISAO', $this->escape($decisao)); ?>
            </p>
        <?php endif; ?>
        <p class="small mb-0"><?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_ENCERRADA_TEXTO'); ?></p>
    </div>
</section>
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
