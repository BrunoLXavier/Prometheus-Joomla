<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AceitaNaTela;

/**
 * A Aceita (mockup "Ficha: Aceita", decisão 5C): o aviso de que as etapas anteriores ficam travadas (RN-72) e o quadro
 * "Para concluir a passagem à execução", com quantos feitos e a barra; cada pendência com a explicação e o "Preencher"
 * do contrato, o "Marcar" do item do handoff ou a ação que a Delegação oferece ao responsável pela execução (com a
 * linha dela, como "aguarda o aceite"); os feitos recolhidos. Com tudo feito, "Handoff concluído em <data>", com a
 * borda de sucesso (RN-40).
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$aceita    = $this->aceita ?? ['concluidoEm' => '', 'itens' => []];
$feitos    = array_filter($aceita['itens'], fn (array $i) => $i['cumprido']);
$pendentes = array_filter($aceita['itens'], fn (array $i) => !$i['cumprido']);
$total     = \count($aceita['itens']);
$titulo    = $this->prospeccao['identificacao'];
$concluido = $aceita['concluidoEm'] !== '';
$janelas   = [
    'contrato' => $this->edita ? $this->janela(
        $this->secao('contrato'),
        Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_CONTRATO', $titulo)
    ) : '',
    'handoff'  => '',
];
?>
<div class="alert alert-info d-flex gap-2" role="status">
    <span class="icon-lock mt-1" aria-hidden="true"></span>
    <span><?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_ACEITA_TRAVADA'); ?></span>
</div>
<section class="card mb-3<?php echo $concluido ? ' border-success border-2' : ''; ?>"
    aria-labelledby="prometheus-quadro">
    <div class="card-body">
        <h2 class="h5<?php echo $concluido ? ' text-success' : ''; ?>" id="prometheus-quadro">
            <?php echo $concluido ? Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_HANDOFF_CONCLUIDO_EM',
                $this->escape($aceita['concluidoEm'])
            ) : Text::_('COM_PROMETHEUS_PROSPECCOES_QUADRO_PASSAGEM'); ?>
            <?php echo Dica::html('COM_PROMETHEUS_PROSPECCOES_QUADRO_PASSAGEM'); ?>
        </h2>
        <p class="small mb-1">
            <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_QUADRO_N_DE_M', \count($feitos), $total); ?>
        </p>
        <progress class="w-100 mb-2" max="<?php echo $total; ?>" value="<?php echo \count($feitos); ?>"></progress>
        <?php foreach ($pendentes as $item) :
            $codigo = $item['codigo'];
            // O responsável pela execução: a ação e a linha vêm da Delegação, que conhece a delegação pendente.
            $oferecida = $codigo === AceitaNaTela::RESPONSAVEL ? $this->acaoDoRequisito($codigo) : null;
            $daDelegacao = $codigo === AceitaNaTela::RESPONSAVEL
                ? ($this->abaDoFeito($codigo)?->feitos[$codigo] ?? '') : '';
            $marcar = $item['acao'] === 'handoff' && $this->podeHandoff ? $this->janela(
                $this->pagina('handoff', '&marcar=' . $codigo),
                Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_HANDOFF', $titulo)
            ) : '';
            $abrir = $item['acao'] === 'handoff' ? $marcar : ($janelas[$item['acao']] ?? '');
            ?>
            <div class="d-flex flex-wrap gap-2 align-items-start border-top py-2" tabindex="-1"
                id="prometheus-requisito-<?php echo $this->escape($codigo); ?>">
                <span class="icon-exclamation-circle text-danger mt-1" aria-hidden="true"></span>
                <span class="col">
                    <span class="fw-bold"><?php echo $this->escape($item['descricao'])
                        . ($item['chave'] === '' ? '' : Dica::html($item['chave'])); ?></span>
                    <?php if ($daDelegacao !== '' || $item['explicacao'] !== '') : ?>
                        <span class="d-block small text-body-secondary">
                            <?php // O texto da Delegação vem escapado por ela (AbaDaFicha). ?>
                            <?php echo $daDelegacao !== '' ? $daDelegacao : $this->escape($item['explicacao']); ?>
                        </span>
                    <?php endif; ?>
                </span>
                <span class="d-flex flex-wrap gap-2">
                    <?php if ($oferecida !== null) : ?>
                        <button type="button"
                            class="btn btn-sm <?php echo $oferecida->primaria ? 'btn-primary' : 'btn-secondary'; ?>"
                            <?php echo $this->janela($oferecida->url, $oferecida->titulo); ?>>
                            <?php echo $this->escape($oferecida->rotulo); ?>
                        </button>
                    <?php elseif ($abrir !== '') : ?>
                        <button type="button" class="btn btn-sm btn-primary" <?php echo $abrir; ?>>
                            <?php echo Text::_($item['acao'] === 'handoff'
                                ? 'COM_PROMETHEUS_PROSPECCOES_MARCAR' : 'COM_PROMETHEUS_PROSPECCOES_PREENCHER'); ?>
                        </button>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
        <?php if ($feitos !== []) : ?>
            <details class="border-top py-2"<?php echo $concluido ? ' open' : ''; ?>>
                <summary>
                    <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_QUADRO_FEITOS', \count($feitos)); ?>
                </summary>
                <ul class="list-unstyled mb-0 mt-2">
                    <?php foreach ($feitos as $item) : ?>
                        <li class="mb-1" id="prometheus-requisito-<?php echo $this->escape($item['codigo']); ?>">
                            <span class="icon-check text-success" aria-hidden="true"></span>
                            <?php echo $this->escape($item['descricao']); ?>
                            <span class="d-block small text-body-secondary ms-4">
                                <?php // O feito vem escapado de quem o produz (AceitaNaTela). ?>
                                <?php echo $item['feito']; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>
    </div>
</section>
