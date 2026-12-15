<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da prospecção (mockup "Ficha: etapa atual"): os avisos de outros componentes (o redirecionamento da
 * condução), a régua, o cabeçalho curto e o quadro da etapa atual, em uma coluna. A recusa de uma transição leva à
 * pendência pelo id prometheus-requisito-<código>. Encerrada (mockup "Ficha encerrada"), o bloco do encerramento e as
 * Observações tomam o lugar do quadro.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
?>
<div class="main-card p-3">
    <?php foreach ($this->avisos as $aviso) : ?>
        <?php // O HTML vem escapado de quem o produz (AbaDaFicha). ?>
        <?php echo $aviso->html; ?>
    <?php endforeach; ?>
    <?php echo $this->loadTemplate('regua'); ?>
    <?php echo $this->loadTemplate('cabecalho'); ?>
    <?php echo $this->loadTemplate($this->encerrada() ? 'encerrada' : 'quadro'); ?>
</div>
