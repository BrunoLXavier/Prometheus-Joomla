<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Layout\LayoutHelper;

/**
 * Campos da empresa nas linhas do mockup. Na empresa nova, o CNPJ vem primeiro, com o aviso ao lado (RF-ORG-001,
 * 005): o script da ficha pergunta ao servidor quando o CNPJ digitado fica completo e mostra o aviso sem bloquear a
 * digitação, e preenche o quadro "Raiz do CNPJ"; também atualiza o segmento quando a CNAE muda (RF-ORG-007).
 *
 * @var array{view: \Prometheus\Component\Empresas\Administrator\View\Empresa\HtmlView} $displayData
 */
$visao  = $displayData['view'];
$novo   = empty($visao->item->id);
$linhas = $novo
    ? [['razao_social', 'nome_fantasia'], ['tipo', 'porte', 'fonte_porte'], ['uf', 'cnae', 'segmento'], ['observacoes']]
    : [
        ['cnpj', 'sigla', 'nome_fantasia'], ['razao_social'], ['tipo', 'porte', 'fonte_porte'],
        ['uf', 'cnae', 'segmento'], ['observacoes'],
    ];
?>
<?php if ($novo) : ?>
    <div class="row">
        <div class="col-12 col-md-4"><?php echo $visao->form->renderField('cnpj'); ?></div>
        <div class="col-12 col-md-8">
            <div class="alert alert-info" role="status" hidden
                data-prometheus-aviso="<?php echo $visao->escape($visao->pedidos['aviso']); ?>"></div>
        </div>
    </div>
<?php endif; ?>
<?php echo LayoutHelper::render('campos', ['form' => $visao->form, 'linhas' => $linhas], __DIR__); ?>
<span hidden data-prometheus-segmento="<?php echo $visao->escape($visao->pedidos['segmento']); ?>"></span>
