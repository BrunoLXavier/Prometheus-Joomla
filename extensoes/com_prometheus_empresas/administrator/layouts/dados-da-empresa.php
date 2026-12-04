<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Campos da empresa, com o aviso do CNPJ logo abaixo dele (RF-ORG-001, 005): o script da ficha pergunta ao servidor
 * quando o CNPJ digitado fica completo e mostra o aviso sem bloquear a digitação; também atualiza o segmento quando a
 * CNAE muda (RF-ORG-007).
 *
 * @var array{view: \Prometheus\Component\Empresas\Administrator\View\Empresa\HtmlView} $displayData
 */
$visao = $displayData['view'];
$novo  = empty($visao->item->id);
?>
<?php foreach ($visao->form->getFieldset('dados') as $campo) : ?>
    <?php echo $campo->renderField(); ?>
    <?php if ($novo && $campo->getAttribute('name') === 'cnpj') : ?>
        <div class="alert alert-info" role="status" hidden
            data-prometheus-aviso="<?php echo $visao->escape($visao->pedidos['aviso']); ?>"></div>
    <?php endif; ?>
<?php endforeach; ?>
<span hidden data-prometheus-segmento="<?php echo $visao->escape($visao->pedidos['segmento']); ?>"></span>
