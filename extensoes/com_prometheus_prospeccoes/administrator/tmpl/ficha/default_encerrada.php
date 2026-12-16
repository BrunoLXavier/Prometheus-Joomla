<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * A prospecção encerrada (RN-72, mockup "Ficha encerrada"): no lugar do quadro, quando e como se encerrou, a decisão
 * da Coordenação, se houve, e o que ainda se faz; depois vêm as Observações (default_observacoes).
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$decisao = Rotulos::valor('decisao_coordenacao', (string) $this->item->decisao_aderencia);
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
