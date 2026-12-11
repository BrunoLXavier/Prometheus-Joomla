<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Janela do que outro componente devolve para a ficha (o Histórico da Auditoria): o HTML vem escapado por ele.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
?>
<div class="p-3">
    <h2 class="visually-hidden"><?php echo $this->escape($this->tituloDaAba); ?></h2>
    <?php echo $this->htmlDaAba; ?>
</div>
