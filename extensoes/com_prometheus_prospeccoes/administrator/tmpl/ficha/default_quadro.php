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
 * feitos e a barra; cada pendência com o ⓘ da regra, o "Preencher" (ou "Registrar a apresentação" e "Avaliar a
 * temperatura", que abre a avaliação e só aparece para o Líder) da seção, o "Escolher" do Líder (a tela Delegar a
 * condução, ou o link de quem confere o requisito) e, para o grupo de dispensa, o "Dispensar"; os feitos
 * recolhidos; no pé, "Mudar para <próxima etapa>" (desabilitado enquanto faltar alguma) e as outras
 * transições (a que leva a um status final abre antes a janela de confirmação).
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$quadro    = $this->quadro;
$proximo   = $quadro['proximo'] ? Rotulos::status($quadro['proximo']) : '';
$feitos    = array_filter($quadro['itens'], fn (array $i) => $i['cumprido'] || $i['dispensado']);
$pendentes = array_filter($quadro['itens'], fn (array $i) => !$i['cumprido'] && !$i['dispensado']);
$total     = \count($quadro['itens']);
// A temperatura abre a avaliação, onde se responde às questões; o papel de cada empresa, a janela Empresas, onde
// cada uma mostra o papel e se preenche; as outras seções abrem os campos delas.
$abrir     = fn (string $secao, string $codigo) => match (true) {
    $secao === 'temperatura'            => $this->pagina('temperatura'),
    $codigo === 'papel_de_cada_empresa' => $this->pagina('empresas'),
    default                             => $this->secao($secao),
};
// Só as transições que quem vê executa (a permissão de cada uma no com_workflow).
$principal = $this->podeTransicao($quadro['principal']) ? $quadro['principal'] : 0;
$outras    = array_filter($quadro['outras'], fn (array $t) => $this->podeTransicao($t['id']));
$acao      = Route::_('index.php?option=com_prometheus_prospeccoes&task=prospeccao.mudarStatus&id='
    . $this->prospeccao['id']);
// Aceita grava o aceite e muda o status de uma vez (RF-ENC-003): o botão e o "Preencher" abrem a janela do aceite, só
// para quem tem "Encerrar a prospecção" e pode executar a transição (decisão 10D). Recusada, Desistência e Não aderente
// abrem a janela de encerramento, que grava a causa e muda o status de uma vez (RN-21), com as mesmas permissões.
$aceita       = $quadro['aceite'];
$tituloAceite = Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_ACEITE', $this->prospeccao['identificacao']);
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
            $rotulo  = Text::_(ChavesDosTextos::botao((string) $item['codigo'], $secao));
            $titulo  = $secao === 'aceite' ? $tituloAceite : Text::_(ChavesDosTextos::SECOES[$secao] ?? $secao);
            $titulo  = $item['codigo'] === 'papel_de_cada_empresa'
                ? Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_EMPRESAS', $this->prospeccao['identificacao'])
                : $titulo;
            // A seção abre para quem edita; a temperatura, só para o Líder; o aceite, só para quem encerra e muda para
            // Aceita, mesmo sem editar (decisão 10D).
            $preencher = $secao === 'aceite' ? $this->encerra && $principal > 0
                : $this->edita && $secao !== '' && ($secao !== 'temperatura' || $this->ehLider);
            $dispensa = $this->pagina('dispensar', '&requisito=' . (int) $item['requisito']);
            $tituloDaDispensa = Text::sprintf('COM_PROMETHEUS_PROSPECCOES_DISPENSAR_TITULO', $item['descricao']);
            // A ação que outra extensão oferece ao requisito (o "Responder" do questionário, das Demandas, M31).
            $oferecida = $this->acaoDoRequisito((string) $item['codigo']);
            ?>
            <div class="d-flex flex-wrap gap-2 align-items-start border-top py-2" tabindex="-1"
                id="prometheus-requisito-<?php echo $this->escape($item['codigo']); ?>">
                <span class="icon-exclamation-circle text-danger mt-1" aria-hidden="true"></span>
                <span class="col">
                    <span class="fw-bold"><?php echo $this->escape($item['descricao'])
                        . Dica::comResumo((string) $item['descricao'], (string) $item['dica']); ?></span>
                    <?php if ($item['explicacao'] !== '') : ?>
                        <span class="d-block small text-body-secondary">
                            <?php echo $this->escape($item['explicacao']); ?>
                        </span>
                    <?php endif; ?>
                </span>
                <span class="d-flex flex-wrap gap-2">
                    <?php if ($oferecida !== null) : ?>
                        <button type="button" class="btn btn-sm btn-primary"
                            <?php echo $this->janela($oferecida->url, $oferecida->titulo); ?>>
                            <?php echo $this->escape($oferecida->rotulo); ?>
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
                    <?php elseif ($preencher) : ?>
                        <button type="button" class="btn btn-sm btn-primary"
                            <?php echo $this->janela($abrir($secao, (string) $item['codigo']), $titulo); ?>>
                            <?php echo $rotulo; ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($item['podeDispensar']) : ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                            <?php echo $this->janela($dispensa, $tituloDaDispensa); ?>>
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
                        <?php
                        // Dispensado, o dado não existe: vale o texto da dispensa. O feito vem escapado de quem o
                        // produz; a explicação é texto simples.
                        $aba   = $item['dispensado'] ? null : $this->abaDoFeito((string) $item['codigo']);
                        $linha = $item['dispensado'] ? Text::_('COM_PROMETHEUS_PROSPECCOES_FEITO_DISPENSADO')
                            : ($item['feito'] !== '' ? $item['feito'] : ($aba?->feitos[$item['codigo']] ?? ''));
                        $linha = $linha !== '' ? $linha : $this->escape($item['explicacao']);
                        $verAvaliacao = $item['secao'] === 'temperatura' && !$item['dispensado'];
                        // O Valor feito abre a janela com a origem e a conta, como o Valor do cabeçalho.
                        $verValor = $item['codigo'] === 'valor_da_prospeccao' && !$item['dispensado'];
                        ?>
                        <li class="mb-1" id="prometheus-requisito-<?php echo $this->escape($item['codigo']); ?>">
                            <span class="icon-check text-success" aria-hidden="true"></span>
                            <?php echo $this->escape($item['descricao']); ?>
                            <?php if ($item['dispensado'] || $item['naoSeAplica']) : ?>
                                <span class="badge bg-secondary">
                                    <?php echo Text::_($item['dispensado'] ? 'COM_PROMETHEUS_PROSPECCOES_DISPENSADO'
                                        : 'COM_PROMETHEUS_PROSPECCOES_NAO_SE_APLICA'); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($linha !== '' || $aba !== null || $verAvaliacao || $verValor) : ?>
                                <span class="d-block small text-body-secondary ms-4">
                                    <?php echo $linha; ?>
                                    <?php if ($aba !== null) : ?>
                                        <button type="button" class="btn btn-link btn-sm p-0 align-baseline"
                                            <?php echo $this->janela(
                                                $this->pagina('aba', '&aba=' . $aba->chave),
                                                Text::_($aba->titulo)
                                            ); ?>>
                                            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VER_AS_RESPOSTAS'); ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($verAvaliacao) : ?>
                                        <button type="button" class="btn btn-link btn-sm p-0 align-baseline"
                                            <?php echo $this->janela(
                                                $this->pagina('temperatura'),
                                                Text::_('COM_PROMETHEUS_PROSPECCOES_SECAO_TEMPERATURA')
                                            ); ?>>
                                            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VER_AVALIACAO'); ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($verValor) : ?>
                                        <button type="button" class="btn btn-link btn-sm p-0 align-baseline"
                                            <?php echo $this->janela($this->pagina('valor'), Text::sprintf(
                                                'COM_PROMETHEUS_PROSPECCOES_JANELA_VALOR',
                                                $this->prospeccao['identificacao']
                                            )); ?>>
                                            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VER_O_VALOR'); ?>
                                        </button>
                                    <?php endif; ?>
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
        <?php if ($principal > 0 || $outras !== []) : ?>
            <form action="<?php echo $acao; ?>" method="post" class="d-flex flex-wrap gap-2 mt-3">
                <?php if ($principal > 0 && $aceita && $this->encerra) : ?>
                    <button type="button" class="btn btn-success"
                        <?php echo $this->janela($this->secao('aceite'), $tituloAceite); ?>>
                        <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_STATUS_ACEITA'); ?>
                    </button>
                <?php elseif ($principal > 0 && !$aceita) : ?>
                    <button type="submit" class="btn btn-success" name="transicao"
                        value="<?php echo (int) $principal; ?>"
                        <?php echo $pendentes === [] ? '' : 'disabled'; ?>>
                        <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_MUDAR_PARA', $this->escape($proximo)); ?>
                    </button>
                <?php endif; ?>
                <?php foreach ($outras as $transicao) : ?>
                    <?php if ($transicao['final']) :
                        if (!$this->encerra) {
                            continue;
                        }

                        $encerrar = $this->secao('encerramento') . '&para=' . $transicao['para'];
                        $tituloEncerrar = Text::sprintf(
                            'COM_PROMETHEUS_PROSPECCOES_CONFIRMAR_PERGUNTA',
                            $this->prospeccao['identificacao'],
                            Rotulos::status($transicao['para'])
                        );
                        ?>
                        <button type="button" class="btn btn-outline-danger"
                            <?php echo $this->janela($encerrar, $tituloEncerrar); ?>>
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
