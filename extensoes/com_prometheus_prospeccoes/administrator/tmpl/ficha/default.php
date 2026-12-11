<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da prospecção (mockup "Ficha: etapa atual"): a régua, o cabeçalho curto e o quadro da etapa atual, em uma
 * coluna. A recusa de uma transição leva à pendência pelo id prometheus-requisito-<código>.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
?>
<div class="main-card p-3">
    <?php echo $this->loadTemplate('regua'); ?>
    <?php echo $this->loadTemplate('cabecalho'); ?>
    <?php echo $this->loadTemplate('quadro'); ?>
</div>
