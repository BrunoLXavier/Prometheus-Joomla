<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\View\Rotulos;

/**
 * Aba Contratos anteriores (RF-ORG-004, RN-25): os contratos de todas as empresas da raiz, que contam para a empresa
 * nova. No celular cada linha vira um cartão.
 *
 * @var array{view: \Prometheus\Component\Empresas\Administrator\View\Empresa\HtmlView} $displayData
 */
$visao  = $displayData['view'];
// Quem consulta os cadastros abre o contrato (só leitura para quem não o mantém).
$abre   = Factory::getApplication()->getIdentity()->authorise('core.manage', EmpresasComponent::OPCAO);
?>
<?php if ($visao->contratos === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_SEM_CONTRATOS'); ?></div>
<?php else : ?>
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CONTRATOS_TITULO'); ?></caption>
        <thead>
            <tr class="d-none d-md-table-row">
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CAMPO_NUMERO_LABEL'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CAMPO_DATA_LABEL'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CAMPO_NATUREZA_LABEL'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_CAMPO_ORIGEM_LABEL'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_EMPRESAS_COLUNA_SITUACAO'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($visao->contratos as $contrato) : ?>
            <tr class="d-block d-md-table-row">
                <th scope="row" class="d-block d-md-table-cell">
                    <?php if ($abre) : ?>
                        <a href="<?php echo $visao->linkDeSaida('abrirContrato', (int) $contrato->id); ?>">
                            <?php echo $visao->escape($contrato->numero); ?>
                        </a>
                    <?php else : ?>
                        <?php echo $visao->escape($contrato->numero); ?>
                    <?php endif; ?>
                </th>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold">
                        <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_DATA_LABEL'); ?>
                    </span>
                    <?php echo HTMLHelper::_('date', $contrato->data, Text::_('DATE_FORMAT_LC4'), null); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold">
                        <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_NATUREZA_LABEL'); ?>
                    </span>
                    <?php echo $visao->escape(Rotulos::de('natureza_servico', $contrato->natureza)); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold">
                        <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_CAMPO_ORIGEM_LABEL'); ?>
                    </span>
                    <?php echo $visao->escape(Rotulos::de('origem_contrato', $contrato->origem)); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold">
                        <?php echo Text::_('COM_PROMETHEUS_EMPRESAS_COLUNA_SITUACAO'); ?>
                    </span>
                    <?php echo LayoutHelper::render('situacao', ['situacao' => $contrato->situacao], __DIR__); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
