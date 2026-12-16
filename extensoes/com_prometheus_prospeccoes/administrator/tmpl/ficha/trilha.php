<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Janela "Trilha simplificada" (mockup): calculada agora, nunca escolhida (RN-67). Os quatro critérios, com o dado
 * da prospecção, o limite (dos parâmetros) e "Atende" ou "Não atende"; embaixo, o que a trilha dispensa. Lista
 * embutida numa janela: sem seleção, em cartões no celular.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$solucao   = $this->solucao ?? ['trilha' => false, 'criterios' => []];
$colunas   = ['COM_PROMETHEUS_PROSPECCOES_COLUNA_CRITERIO', 'COM_PROMETHEUS_PROSPECCOES_COLUNA_NA_PROSPECCAO',
    'COM_PROMETHEUS_PROSPECCOES_COLUNA_LIMITE', 'COM_PROMETHEUS_PROSPECCOES_COLUNA_SITUACAO'];
$criterios = [
    'valor'                   => 'COM_PROMETHEUS_PROSPECCOES_TRILHA_CRITERIO_VALOR',
    'contratacao'             => 'COM_PROMETHEUS_PROSPECCOES_TRILHA_CRITERIO_CONTRATACAO',
    'propriedade_intelectual' => 'COM_PROMETHEUS_PROSPECCOES_TRILHA_CRITERIO_PI',
    'prazo'                   => 'COM_PROMETHEUS_PROSPECCOES_TRILHA_CRITERIO_PRAZO',
];
[$selo, $nome, $explicacao] = $solucao['trilha']
    ? ['bg-success', 'COM_PROMETHEUS_PROSPECCOES_TRILHA_SIMPLIFICADA', 'COM_PROMETHEUS_PROSPECCOES_TRILHA_ATENDE_TODOS']
    : [
        'bg-secondary',
        'COM_PROMETHEUS_PROSPECCOES_TRILHA_COMPLETA',
        'COM_PROMETHEUS_PROSPECCOES_TRILHA_NAO_ATENDE_TODOS',
    ];
?>
<div class="p-3">
    <p>
        <span class="badge <?php echo $selo; ?>"><?php echo Text::_($nome); ?></span>
        <?php echo Text::_($explicacao); ?>
    </p>
    <table class="table">
        <thead>
            <tr class="d-none d-md-table-row">
                <?php foreach ($colunas as $coluna) : ?>
                    <th scope="col"><?php echo Dica::coluna($coluna); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($solucao['criterios'] as $codigo => $criterio) : ?>
                <tr class="d-block d-md-table-row">
                    <th scope="row" class="d-block d-md-table-cell">
                        <?php echo Text::_($criterios[$codigo] ?? $codigo); ?>
                    </th>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold"><?php echo Text::_($colunas[1]); ?></span>
                        <?php echo $this->escape($criterio['naProspeccao']); ?>
                    </td>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold"><?php echo Text::_($colunas[2]); ?></span>
                        <?php echo $this->escape($criterio['limite']); ?>
                    </td>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold"><?php echo Text::_($colunas[3]); ?></span>
                        <?php [$cor, $situacao] = $criterio['atende']
                            ? ['bg-success', 'COM_PROMETHEUS_PROSPECCOES_TRILHA_ATENDE']
                            : ['bg-secondary', 'COM_PROMETHEUS_PROSPECCOES_TRILHA_NAO_ATENDE']; ?>
                        <span class="badge <?php echo $cor; ?>"><?php echo Text::_($situacao); ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="small text-body-secondary mb-0"><?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_DISPENSA'); ?></p>
</div>
