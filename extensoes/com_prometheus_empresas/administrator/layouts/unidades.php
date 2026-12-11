<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\Extension\Mascara;
use Prometheus\Component\Empresas\Administrator\View\Rotulos;

/**
 * Aba Unidades (RF-ORG-002): as empresas da raiz, a matriz primeiro; o nome de outra unidade abre a consulta dela
 * na janela (ADR 0018). No celular cada linha vira um cartão.
 *
 * @var array{view: \Prometheus\Component\Empresas\Administrator\View\Empresa\HtmlView} $displayData
 */
$visao = $displayData['view'];
?>
<table class="table">
    <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_UNIDADES'); ?></caption>
    <thead>
        <tr class="d-none d-md-table-row">
            <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_COLUNA_UNIDADE'); ?></th>
            <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CAMPO_CNPJ_LABEL'); ?></th>
            <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CAMPO_UF_LABEL'); ?></th>
            <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_COLUNA_SITUACAO'); ?></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($visao->unidades as $unidade) :
        $papel = $unidade->ordem === EmpresasComponent::ORDEM_DA_MATRIZ
            ? Text::_('COM_PROMETHEUS_EMPRESAS_MATRIZ')
            : Text::_('COM_PROMETHEUS_EMPRESAS_UNIDADE');
        $nome  = $unidade->nome_fantasia !== '' ? $papel . ' · ' . $unidade->nome_fantasia : $papel;
        ?>
        <tr class="d-block d-md-table-row">
            <th scope="row" class="d-block d-md-table-cell">
                <?php if ((int) $unidade->id === (int) $visao->item->id) : ?>
                    <?php echo $visao->escape($nome); ?>
                <?php else : ?>
                    <?php echo Referencia::link([
                        'nome'   => $nome,
                        'opcao'  => EmpresasComponent::OPCAO,
                        'ficha'  => 'empresa',
                        'id'     => (int) $unidade->id,
                        'janela' => true,
                        'pagina' => $visao->enderecoDeSaida('abrirUnidade', (int) $unidade->id),
                    ]); ?>
                <?php endif; ?>
            </th>
            <td class="d-block d-md-table-cell">
                <span class="d-md-none fw-bold">
                    <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_CNPJ_LABEL'); ?>
                </span>
                <?php echo $visao->escape(Mascara::cnpj($unidade->cnpj)); ?>
            </td>
            <td class="d-block d-md-table-cell">
                <span class="d-md-none fw-bold">
                    <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_UF_LABEL'); ?>
                </span>
                <?php echo $visao->escape(Rotulos::de('uf', $unidade->uf)); ?>
            </td>
            <td class="d-block d-md-table-cell">
                <span class="d-md-none fw-bold">
                    <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_COLUNA_SITUACAO'); ?>
                </span>
                <?php echo LayoutHelper::render('situacao', ['situacao' => $unidade->situacao], __DIR__); ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
