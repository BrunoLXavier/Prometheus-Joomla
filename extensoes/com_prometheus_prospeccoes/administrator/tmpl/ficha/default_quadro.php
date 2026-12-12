<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;

/**
 * O quadro da etapa atual (RF-PRO-014): "Para chegar a <próxima etapa>", com o ⓘ de como a etapa funciona, quantos
 * feitos e a barra; cada pendência com
 * o ⓘ da regra, o "Preencher" (ou "Registrar a apresentação" e "Avaliar a temperatura", que abre a avaliação) da
 * seção, o "Escolher" do Líder (a tela Delegar a condução, ou o link de quem confere o requisito) e, para o grupo de
 * dispensa, o
 * "Dispensar"; os feitos recolhidos; no pé, "Mudar para <próxima etapa>" (desabilitado enquanto faltar alguma) e as
 * outras transições (a que leva a um status final abre antes a janela de confirmação).
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$quadro    = $this->quadro;
$proximo   = $quadro['proximo'] ? Rotulos::status($quadro['proximo']) : '';
$feitos    = array_filter($quadro['itens'], fn (array $i) => $i['cumprido'] || $i['dispensado']);
$pendentes = array_filter($quadro['itens'], fn (array $i) => !$i['cumprido'] && !$i['dispensado']);
$total     = \count($quadro['itens']);
$botoes    = [
    'apresentacao' => 'COM_PROMETHEUS_PROSPECCOES_REGISTRAR_APRESENTACAO',
    'temperatura'  => 'COM_PROMETHEUS_PROSPECCOES_AVALIAR_TEMPERATURA',
];
// A temperatura abre a avaliação, onde se responde às questões; as outras seções abrem os campos delas.
$abrir     = fn (string $secao) => $secao === 'temperatura' ? $this->pagina('temperatura') : $this->secao($secao);
// O questionário se responde nas Demandas, com a permissão de registrar demanda.
$responde     = $this->getCurrentUser()->authorise('core.create', 'com_prometheus_demandas');
$questionario = 'index.php?option=com_prometheus_demandas&view=questionario&prospeccao=' . $this->prospeccao['id'];
$acao      = Route::_('index.php?option=com_prometheus_prospeccoes&task=prospeccao.mudarStatus&id='
    . $this->prospeccao['id']);
?>
<section class="card" aria-labelledby="prometheus-quadro">
    <div class="card-body">
        <h2 class="h5" id="prometheus-quadro">
            <?php echo $proximo === ''
                ? Text::_('COM_PROMETHEUS_PROSPECCOES_QUADRO_SEM_PROXIMA')
                : Text::sprintf('COM_PROMETHEUS_PROSPECCOES_QUADRO_PARA_CHEGAR', $this->escape($proximo)); ?>
            <?php echo Dica::html('COM_PROMETHEUS_PROSPECCOES_QUADRO_COMO_FUNCIONA'); ?>
        </h2>
        <?php if ($total > 0) : ?>
            <p class="small mb-1">
                <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_QUADRO_N_DE_M', \count($feitos), $total); ?>
            </p>
            <progress class="w-100 mb-2" max="<?php echo $total; ?>" value="<?php echo \count($feitos); ?>"></progress>
        <?php endif; ?>
        <?php if ($proximo !== '' && $pendentes === []) : ?>
            <p class="text-success fw-bold mb-1">
                <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_PRONTO_PARA', $this->escape($proximo)); ?>
            </p>
        <?php endif; ?>
        <?php foreach ($pendentes as $item) :
            $secao   = (string) $item['secao'];
            $rotulo  = Text::_($botoes[$secao] ?? 'COM_PROMETHEUS_PROSPECCOES_PREENCHER');
            $titulo  = Text::_(ChavesDosTextos::SECOES[$secao] ?? $secao);
            $dispensa = $this->pagina('dispensar', '&requisito=' . (int) $item['requisito']);
            ?>
            <div class="d-flex flex-wrap gap-2 align-items-start border-top py-2" tabindex="-1"
                id="prometheus-requisito-<?php echo $this->escape($item['codigo']); ?>">
                <span class="icon-exclamation-circle text-danger mt-1" aria-hidden="true"></span>
                <span class="flex-fill fw-bold"><?php echo $this->escape($item['descricao'])
                    . Dica::comResumo((string) $item['descricao'], (string) $item['dica']); ?></span>
                <span class="d-flex flex-wrap gap-2">
                    <?php if ($item['codigo'] === 'questionario_respondido' && $responde) : ?>
                        <button type="button" class="btn btn-sm btn-primary"
                            <?php echo $this->janela(
                                $questionario,
                                Text::_('COM_PROMETHEUS_PROSPECCOES_QUESTIONARIO')
                            ); ?>>
                            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_RESPONDER'); ?>
                        </button>
                    <?php elseif ($secao === 'lider' || ($secao === '' && $item['link'] !== '')) : ?>
                        <?php // O Líder se escolhe na Delegação (só para quem delega); o link vem de quem confere. ?>
                        <?php $escolher = $secao === 'lider' ? $this->delegar : (string) $item['link']; ?>
                        <?php if ($escolher !== '') : ?>
                            <a class="btn btn-sm btn-primary"
                                href="<?php echo $this->escape(Route::_($escolher, false)); ?>">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_ESCOLHER'); ?>
                            </a>
                        <?php endif; ?>
                    <?php elseif ($this->edita && $secao !== '') : ?>
                        <button type="button" class="btn btn-sm btn-primary"
                            <?php echo $this->janela($abrir($secao), $titulo); ?>><?php echo $rotulo; ?></button>
                    <?php endif; ?>
                    <?php if ($item['podeDispensar']) : ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                            <?php echo $this->janela($dispensa, Text::_('COM_PROMETHEUS_PROSPECCOES_DISPENSAR')); ?>>
                            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_DISPENSAR'); ?>
                        </button>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
        <?php if ($feitos !== []) : ?>
            <details class="border-top py-2">
                <summary>
                    <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_QUADRO_FEITOS', \count($feitos)); ?>
                </summary>
                <ul class="list-unstyled mb-0 mt-2">
                    <?php foreach ($feitos as $item) : ?>
                        <li id="prometheus-requisito-<?php echo $this->escape($item['codigo']); ?>">
                            <span class="icon-check text-success" aria-hidden="true"></span>
                            <?php echo $this->escape($item['descricao']); ?>
                            <?php if ($item['secao'] === 'temperatura' && !$item['dispensado']) : ?>
                                <button type="button" class="btn btn-link btn-sm p-0 align-baseline"
                                    <?php echo $this->janela(
                                        $this->pagina('temperatura'),
                                        Text::_('COM_PROMETHEUS_PROSPECCOES_SECAO_TEMPERATURA')
                                    ); ?>>
                                    <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VER_AVALIACAO'); ?>
                                </button>
                            <?php endif; ?>
                            <?php if ($item['dispensado']) : ?>
                                <span class="badge bg-secondary">
                                    <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_DISPENSADO'); ?>
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>
        <?php if ($quadro['semConferencia'] !== []) : ?>
            <p class="small text-body-secondary mb-0">
                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_QUADRO_SEM_CONFERENCIA'); ?>
            </p>
        <?php endif; ?>
        <?php if ($this->transita && ($quadro['principal'] > 0 || $quadro['outras'] !== [])) : ?>
            <form action="<?php echo $acao; ?>" method="post" class="d-flex flex-wrap gap-2 mt-3">
                <?php if ($quadro['principal'] > 0) : ?>
                    <button type="submit" class="btn btn-success" name="transicao"
                        value="<?php echo (int) $quadro['principal']; ?>"
                        <?php echo $pendentes === [] ? '' : 'disabled'; ?>>
                        <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_MUDAR_PARA', $this->escape($proximo)); ?>
                    </button>
                <?php endif; ?>
                <?php foreach ($quadro['outras'] as $transicao) : ?>
                    <?php if ($transicao['final']) :
                        $confirmar = $this->pagina('confirmar', '&transicao=' . (int) $transicao['id']);
                        ?>
                        <button type="button" class="btn btn-outline-danger"
                            <?php echo $this->janela($confirmar, $transicao['titulo']); ?>>
                            <?php echo $this->escape($transicao['titulo']); ?>
                        </button>
                    <?php else : ?>
                        <button type="submit" class="btn btn-outline-secondary" name="transicao"
                            value="<?php echo (int) $transicao['id']; ?>">
                            <?php echo $this->escape($transicao['titulo']); ?>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        <?php endif; ?>
    </div>
</section>
