<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Prometheus\Component\Termos\Administrator\View\Traducoes\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$origens = [
    'arquivo' => ['COM_PROMETHEUS_TERMOS_ORIGEM_ARQUIVO_DE', 'COM_PROMETHEUS_TERMOS_TRADUZIR_SOBREPOSICAO'],
    'valor'   => ['COM_PROMETHEUS_TERMOS_ORIGEM_VALOR_DE', 'COM_PROMETHEUS_TERMOS_TRADUZIR_VALOR'],
    'moeda'   => ['COM_PROMETHEUS_TERMOS_ORIGEM_MOEDA_DE', 'COM_PROMETHEUS_TERMOS_TRADUZIR_MOEDA'],
    'email'   => ['COM_PROMETHEUS_TERMOS_ORIGEM_EMAIL_DE', 'COM_PROMETHEUS_TERMOS_TRADUZIR_EMAIL'],
];
$ordem   = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_termos&view=traducoes'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <p class="alert alert-info">
            <?php echo Text::sprintf(
                'COM_PROMETHEUS_TERMOS_PENDENCIAS_POR_IDIOMA',
                (int) ($this->porIdioma['pt-BR'] ?? 0),
                (int) ($this->porIdioma['en-US'] ?? 0),
                (int) ($this->porIdioma['es-ES'] ?? 0)
            ); ?>
        </p>
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <?php echo Text::_('COM_PROMETHEUS_TERMOS_SEM_PENDENCIAS'); ?>
            </div>
        <?php else : ?>
            <table class="table" id="traducaoList">
                <caption class="visually-hidden">
                    <?php echo Text::_('COM_PROMETHEUS_TERMOS_TRADUCOES_TITULO'); ?>
                </caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_TEXTO',
                                'texto',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_ORIGEM',
                                'origem',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_PENDENCIA',
                                'idioma',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_TERMOS_COLUNA_ONDE_TRADUZIR',
                                'onde',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $pendencia) :
                    [$origem, $traduzir] = $origens[$pendencia->origem];
                    ?>
                    <tr class="d-block d-md-table-row">
                        <th scope="row" class="d-block d-md-table-cell text-break">
                            <?php echo $this->escape($pendencia->texto); ?>
                        </th>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_TERMOS_COLUNA_ORIGEM'); ?>
                            </span>
                            <?php echo Text::sprintf($origem, $this->escape($pendencia->onde)); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_TERMOS_COLUNA_PENDENCIA'); ?>
                            </span>
                            <?php if ($pendencia->sinonimo === '') : ?>
                                <?php echo Text::sprintf(
                                    'COM_PROMETHEUS_TERMOS_PENDENCIA_FALTA',
                                    $this->escape($pendencia->idioma)
                                ); ?>
                            <?php else : ?>
                                <?php echo Text::sprintf(
                                    'COM_PROMETHEUS_TERMOS_PENDENCIA_SINONIMO',
                                    $pendencia->idioma,
                                    $this->escape($pendencia->sinonimo),
                                    $this->escape($pendencia->termo)
                                ); ?>
                            <?php endif; ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <a href="<?php echo $this->escape(Route::_($pendencia->link, false)); ?>">
                                <?php echo Text::_($traduzir); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
