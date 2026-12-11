<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Quadro "Raiz do CNPJ" da empresa nova (mockup): aparece quando o CNPJ digitado fica completo e válido, com o que o
 * aviso do servidor traz da raiz. O script da ficha preenche cada valor como texto.
 */
?>
<div class="card" hidden data-prometheus-raiz>
    <div class="card-body">
        <h2 class="card-title h5"><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_RAIZ_DO_CNPJ'); ?></h2>
        <dl>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_RAIZ'); ?></dt>
            <dd data-prometheus-raiz-valor="raiz"></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CAMPO_SIGLA_LABEL'); ?></dt>
            <dd data-prometheus-raiz-valor="sigla"></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_MATRIZ'); ?></dt>
            <dd data-prometheus-raiz-valor="matriz"></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_COLUNA_UNIDADES'); ?></dt>
            <dd data-prometheus-raiz-valor="unidades"></dd>
            <dt><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_EMPRESA_NOVA_ROTULO'); ?></dt>
            <dd><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CALCULADA_AO_SALVAR'); ?></dd>
        </dl>
    </div>
</div>
