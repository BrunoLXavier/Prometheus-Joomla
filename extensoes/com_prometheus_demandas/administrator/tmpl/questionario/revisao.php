<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Demandas\Administrator\View\Rotulos;

/**
 * O resumo antes de gravar (RF-DEM-013): o resultado calculado, o aviso de área diferente da do Líder e as respostas,
 * cada uma com "Alterar". Na ficha, "Gravar respostas"; no registro da demanda, "Usar estas respostas" as leva ao
 * formulário, que as grava com a prospecção.
 *
 * @var \Prometheus\Component\Demandas\Administrator\View\Questionario\HtmlView $this
 */
$opcao     = 'index.php?option=com_prometheus_demandas';
$perguntas = Route::_($opcao . '&view=questionario' . $this->destino(), false);
$revisao   = $this->revisao;
$resultado = $revisao['resultado'];
$total     = $this->versao === null ? 0 : \count($this->versao->perguntas);
$completo  = $revisao['erro'] === '' && $revisao['faltam'] === [] && $total > 0;
$area      = (string) ($resultado['area'] ?? '');
$aderencia = (string) ($resultado['resultado_aderencia'] ?? '');
$nomeDaAderencia = Rotulos::valor('resultado_aderencia', $aderencia);
$selo      = $aderencia === 'dentro_do_perfil' ? 'bg-success' : 'bg-warning text-dark';
$primeira  = $perguntas . '#prometheus-pergunta-' . ($revisao['faltam'][0] ?? 1);
$siglas    = array_filter(array_map(
    fn (array $i) => $i['papel'] !== '' && $i['sigla'] !== '' ? $i['sigla'] : '',
    $revisao['itens']
));
$apoio     = array_map(fn (string $a) => Rotulos::valor('area', $a), (array) ($resultado['areas_apoio'] ?? []));
$respostas = json_encode(
    ['versao' => $this->versao?->id, 'escolhas' => $this->escolhas],
    JSON_THROW_ON_ERROR
);
?>
<div class="p-3" data-prometheus-revisao>
    <?php if ($revisao['erro'] !== '') : ?>
        <div class="alert alert-danger" role="alert"><?php echo $this->escape($revisao['erro']); ?></div>
    <?php endif; ?>
    <div class="card mb-3">
        <div class="card-body">
            <p class="mb-2">
                <?php echo Text::sprintf(
                    'COM_PROMETHEUS_DEMANDAS_RESPONDIDAS_DA_VERSAO',
                    \count($revisao['itens']),
                    $total,
                    (int) $this->versao?->numero
                ); ?>
            </p>
            <?php if ($completo) : ?>
                <dl class="row mb-0">
                    <dt class="col-sm-4"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_DIMENSAO_ADERENCIA'); ?></dt>
                    <dd class="col-sm-8">
                        <span class="badge <?php echo $selo; ?>">
                            <?php echo $this->escape($nomeDaAderencia); ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_AREA_PRINCIPAL'); ?></dt>
                    <dd class="col-sm-8"><?php echo $this->escape(Rotulos::valor('area', $area) ?: '—'); ?></dd>
                    <dt class="col-sm-4"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_AREAS_DE_APOIO'); ?></dt>
                    <dd class="col-sm-8"><?php echo $this->escape($apoio === [] ? '—' : implode(', ', $apoio)); ?></dd>
                    <dt class="col-sm-4"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_DIMENSAO_NATUREZA'); ?></dt>
                    <dd class="col-sm-8">
                        <?php echo $this->escape(
                            Rotulos::valor('natureza_servico', (string) ($resultado['natureza'] ?? '')) ?: '—'
                        ); ?>
                    </dd>
                    <?php if ($siglas !== []) : ?>
                        <dt class="col-sm-4"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_MATURIDADE'); ?></dt>
                        <dd class="col-sm-8"><?php echo $this->escape(\count($siglas) === 2
                            ? Text::sprintf('COM_PROMETHEUS_DEMANDAS_MATURIDADE_DUAS', ...array_values($siglas))
                            : implode(', ', $siglas)); ?></dd>
                    <?php endif; ?>
                </dl>
            <?php elseif ($revisao['faltam'] !== []) : ?>
                <p class="mb-0 text-danger">
                    <?php echo Text::sprintf('COM_PROMETHEUS_DEMANDAS_FALTAM', implode(', ', $revisao['faltam'])); ?>
                    <a href="<?php echo $this->escape($primeira); ?>" data-prometheus-ir="">
                        <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_IR'); ?>
                    </a>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($completo && $this->lider !== null && $area !== '' && $this->lider['area'] !== $area) : ?>
        <div class="alert alert-warning">
            <?php echo Text::sprintf(
                'COM_PROMETHEUS_DEMANDAS_AVISO_AREA',
                $this->escape(Rotulos::valor('area', $area)),
                $this->escape($this->lider['nome']),
                $this->escape(Rotulos::valor('area', $this->lider['area']) ?: '—')
            ); ?>
        </div>
    <?php endif; ?>
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_REVISAR_RESPOSTAS'); ?></caption>
        <thead>
            <tr class="d-none d-md-table-row">
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_COLUNA_PERGUNTA'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_COLUNA_RESPOSTA'); ?></th>
                <th scope="col">
                    <span class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_ALTERAR'); ?></span>
                </th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($revisao['itens'] as $i => $item) : ?>
            <tr class="d-block d-md-table-row">
                <th scope="row" class="d-block d-md-table-cell">
                    <?php echo ($i + 1) . '. ' . $this->escape($item['enunciado']); ?>
                </th>
                <td class="d-block d-md-table-cell">
                    <?php if ($item['sigla'] !== '') : ?>
                        <span class="badge bg-secondary"><?php echo $this->escape($item['sigla']); ?></span>
                    <?php endif; ?>
                    <?php echo $this->escape($item['opcao']); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <a href="<?php echo $this->escape($perguntas . '#prometheus-pergunta-' . ($i + 1)); ?>">
                        <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_ALTERAR'); ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <form action="<?php echo Route::_($opcao . '&view=questionario&layout=revisao' . $this->destino()); ?>"
        method="post" name="adminForm" id="item-form" class="form-validate d-flex flex-wrap gap-2">
        <?php if ($completo && $this->prospeccao > 0) : ?>
            <button type="submit" class="btn btn-primary" name="task" value="questionario.gravar">
                <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_GRAVAR_RESPOSTAS'); ?>
            </button>
        <?php elseif ($completo) : ?>
            <button type="button" class="btn btn-primary"
                data-prometheus-usar="<?php echo $this->escape($respostas); ?>"
                data-prometheus-resumo="<?php echo $this->escape($nomeDaAderencia); ?>">
                <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_USAR_RESPOSTAS'); ?>
            </button>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?php echo $this->escape($perguntas); ?>">
            <?php echo Text::_('COM_PROMETHEUS_DEMANDAS_VOLTAR_AS_PERGUNTAS'); ?>
        </a>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
