<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Delegacao\Administrator\Extension\TelaDaDelegacao;

/**
 * Delegar a condução ou a execução (mockups "Delegar a condução" e "Delegar a execução"): a área (trocá-la recarrega a
 * fila pelo formulário GET à parte, que o campo preenche e envia; o campo fica no adminForm, na ordem do mockup, com a
 * barra de preenchimento e o "→ Ir" do padrão), a justificativa acima da fila (escrita antes do clique) e a fila com
 * posição, carga contra o limite e alinhamento ao tema, com o botão "Designar" em cada linha: ele delega na hora, e o
 * do sugerido é o primário. Na execução, o Líder vem primeiro, marcado, e a execução já pendente aparece no lugar da
 * fila (a quem, desde quando). Com a execução já aceita (mockup "Delegar a execução: troca do responsável"), o aviso
 * diz quem é o responsável e desde quando, o motivo da troca vem antes da área, obrigatório, e o responsável fica
 * marcado na fila, sem o Designar (decisão 4B), e a sugestão vai ao primeiro da fila depois dele (decisão 7B). Na
 * prospecção sem área, o campo abre em "Escolha a área" e a fila só aparece depois da escolha (PEN-223). O Designar
 * não usa a validação do navegador: a recusa é do servidor, com o "→ Ir" e o digitado de volta (RN-35).
 *
 * @var \Prometheus\Component\Delegacao\Administrator\View\Delegar\HtmlView $this
 */
$fila     = $this->fila;
$execucao = $this->tipo === TelaDaDelegacao::EXECUCAO;
$colunas  = [
    'COM_PROMETHEUS_DELEGACAO_COLUNA_POS',
    'COM_PROMETHEUS_DELEGACAO_COLUNA_COLABORADOR',
    $execucao ? 'COM_PROMETHEUS_DELEGACAO_COLUNA_EXECUCAO' : 'COM_PROMETHEUS_DELEGACAO_COLUNA_CARGA',
    'COM_PROMETHEUS_DELEGACAO_COLUNA_ALINHAMENTO',
    'COM_PROMETHEUS_DELEGACAO_COLUNA_DESIGNAR',
];
?>
<div class="main-card p-3">
    <?php if ($this->pendente !== null) : ?>
        <div class="alert alert-info">
            <?php echo Text::sprintf(
                'COM_PROMETHEUS_DELEGACAO_EXECUCAO_PENDENTE',
                $this->escape($this->pendente['nome']),
                HTMLHelper::_('date', $this->pendente['desde'], Text::_('DATE_FORMAT_LC5'))
            ); ?>
        </div>
    <?php else : ?>
        <form action="<?php echo Route::_('index.php'); ?>" method="get" id="prometheus-delegar-area">
            <input type="hidden" name="option" value="com_prometheus_delegacao">
            <input type="hidden" name="view" value="delegar">
            <input type="hidden" name="prospeccao" value="<?php echo (int) $this->prospeccao['id']; ?>">
            <input type="hidden" name="tipo" value="<?php echo $this->escape($this->tipo); ?>">
            <input type="hidden" name="area" value="<?php echo $this->escape($this->area); ?>">
        </form>
        <form action="<?php echo Route::_('index.php?option=com_prometheus_delegacao'); ?>" method="post"
            name="adminForm" id="adminForm" class="form-validate">
            <?php if ($this->responsavel !== null) : ?>
                <div class="alert alert-info">
                    <?php echo Text::sprintf(
                        'COM_PROMETHEUS_DELEGACAO_TROCA_DO_RESPONSAVEL',
                        $this->escape($this->responsavel['nome']),
                        HTMLHelper::_('date', $this->responsavel['desde'], Text::_('DATE_FORMAT_LC4'), null)
                    ); ?>
                </div>
                <?php echo $fila['linhas'] !== [] ? $this->form->renderField('motivo_da_troca') : ''; ?>
            <?php endif; ?>
            <?php echo $this->form->renderField('area'); ?>
            <?php if ($this->area === '') : ?>
                <p class="text-body-secondary">
                    <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_FILA_DEPOIS_DA_AREA'); ?>
                </p>
            <?php elseif ($fila['linhas'] === []) : ?>
                <div class="alert alert-info">
                    <?php echo Text::_($execucao ? 'COM_PROMETHEUS_DELEGACAO_FILA_VAZIA_EXECUCAO'
                        : 'COM_PROMETHEUS_DELEGACAO_FILA_VAZIA'); ?>
                </div>
            <?php else : ?>
                <?php echo $this->form->renderField('justificativa'); ?>
                <table class="table">
                    <caption class="visually-hidden">
                        <?php echo Text::_($execucao ? 'COM_PROMETHEUS_DELEGACAO_FILA_EXECUCAO'
                            : 'COM_PROMETHEUS_DELEGACAO_FILA'); ?>
                    </caption>
                    <thead>
                        <tr class="d-none d-md-table-row">
                            <?php foreach ($colunas as $coluna) : ?>
                                <th scope="col"><?php echo Dica::coluna($coluna); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fila['linhas'] as $linha) : ?>
                            <tr class="d-block d-md-table-row">
                                <td class="d-inline-block d-md-table-cell fw-bold">
                                    <?php echo (int) $linha['posicao']; ?>
                                </td>
                                <th scope="row" class="d-inline-block d-md-table-cell">
                                    <?php echo $this->escape($linha['nome']); ?>
                                    <?php if ($linha['lider']) : ?>
                                        <span class="badge bg-secondary">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_LIDER_DESTA_PROSPECCAO'); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($linha['atual']) : ?>
                                        <span class="badge bg-info">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_RESPONSAVEL_ATUAL'); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($linha['id'] === $fila['sugerido']) : ?>
                                        <span class="badge bg-primary">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_SUGERIDO'); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($linha['exige']) : ?>
                                        <span class="badge bg-warning text-dark">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_EXIGE_JUSTIFICATIVA'); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($linha['id'] === $this->escolhido) : ?>
                                        <span class="badge bg-success">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_ESCOLHIDO'); ?>
                                        </span>
                                    <?php endif; ?>
                                </th>
                                <td class="d-block d-md-table-cell">
                                    <span class="d-md-none fw-bold"><?php echo Text::_($colunas[2]); ?></span>
                                    <?php echo Text::sprintf(
                                        'COM_PROMETHEUS_DELEGACAO_CARGA_DE',
                                        $linha['carga'],
                                        $fila['limite']
                                    ); ?>
                                    <?php if ($linha['cheio']) : ?>
                                        <span class="badge bg-danger">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_CHEIA'); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="d-block d-md-table-cell">
                                    <span class="d-md-none fw-bold"><?php echo Text::_($colunas[3]); ?></span>
                                    <?php echo Text::_($linha['principal'] ? 'COM_PROMETHEUS_DELEGACAO_AREA_PRINCIPAL'
                                        : 'COM_PROMETHEUS_DELEGACAO_AREA_APOIO'); ?>
                                </td>
                                <td class="d-grid d-md-table-cell">
                                    <?php if ($linha['atual']) : ?>
                                        <span class="small text-body-secondary">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_JA_E_O_RESPONSAVEL'); ?>
                                        </span>
                                    <?php else : ?>
                                        <?php
                                        $primario = $this->escolhido > 0 ? $linha['id'] === $this->escolhido
                                            : $linha['id'] === $fila['sugerido'];
                                        $rotulo   = Text::sprintf(
                                            'COM_PROMETHEUS_DELEGACAO_DESIGNAR_NOME',
                                            $linha['nome']
                                        );
                                        ?>
                                        <button type="submit" name="colaborador"
                                            value="<?php echo (int) $linha['id']; ?>"
                                            class="btn <?php echo $primario ? 'btn-primary' : 'btn-secondary'; ?>"
                                            formnovalidate aria-label="<?php echo $this->escape($rotulo); ?>">
                                            <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_DESIGNAR'); ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <input type="hidden" name="prospeccao" value="<?php echo (int) $this->prospeccao['id']; ?>">
            <input type="hidden" name="tipo" value="<?php echo $this->escape($this->tipo); ?>">
            <input type="hidden" name="task" value="delegacao.delegar">
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
        <?php if ($this->area !== '') : ?>
            <p class="small text-body-secondary mb-0">
                <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_NINGUEM_DISPONIVEL'); ?>
                <button type="button" class="btn btn-link p-0 align-baseline"
                    data-joomla-dialog="<?php echo $this->escape($this->janelaDaFilaEsgotada()); ?>"
                    data-close-on-message data-reload-on-close>
                    <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_REGISTRAR_ESGOTADA'); ?>
                </button>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</div>
