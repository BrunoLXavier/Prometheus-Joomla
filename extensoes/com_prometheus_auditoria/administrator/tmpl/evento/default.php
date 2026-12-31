<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Auditoria\Administrator\Model\Rotulos;

/** @var \Prometheus\Component\Auditoria\Administrator\View\Evento\HtmlView $this */

// Motivo, valores e nomes vêm de quem usa o sistema: tudo sai escapado (ponto de atenção 5 do plano).
$evento = $this->evento;
?>
<div class="main-card p-3">
    <dl class="mb-0">
        <dt><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_QUANDO'); ?></dt>
        <dd><?php echo DataNaTela::comHora($evento->criado); ?></dd>
        <dt><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_QUEM'); ?></dt>
        <dd class="text-break">
            <?php echo $this->escape(Rotulos::quem($evento->quem, (int) $evento->usuario_id)); ?>
        </dd>
        <dt><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_ACAO'); ?></dt>
        <dd>
            <?php echo $this->escape(Rotulos::acaoDoEvento($evento)); ?>
            <?php if (Rotulos::reclassificado($evento)) : ?>
                <div class="small text-muted">
                    <?php echo $this->escape(
                        Text::sprintf('COM_PROMETHEUS_AUDITORIA_GRAVADO_ANTES', Rotulos::acao($evento->acao))
                    ); ?>
                </div>
            <?php endif; ?>
        </dd>
        <dt><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_REGISTRO'); ?></dt>
        <dd class="text-break">
            <?php echo $this->escape(Rotulos::registro($evento->contexto, (int) $evento->registro_id)); ?>
            <div class="small text-muted"><?php echo $this->escape($evento->contexto); ?></div>
        </dd>
        <dt><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_MOTIVO'); ?></dt>
        <dd class="text-break">
            <?php echo $evento->motivo === null || $evento->motivo === ''
                ? Text::_('COM_PROMETHEUS_AUDITORIA_VAZIO')
                : nl2br($this->escape($evento->motivo)); ?>
        </dd>
    </dl>
</div>
<?php if ($this->linhas !== []) : ?>
    <div class="main-card mt-3">
        <table class="table" id="campoList">
            <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_AUDITORIA_CAMPOS'); ?></caption>
            <thead>
                <tr class="d-none d-md-table-row">
                    <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_CAMPO'); ?></th>
                    <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_ANTES'); ?></th>
                    <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_AUDITORIA_COLUNA_DEPOIS'); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($this->linhas as $linha) : ?>
                <tr class="d-block d-md-table-row">
                    <th scope="row" class="d-block d-md-table-cell text-break">
                        <?php echo $this->escape($linha['campo']); ?>
                    </th>
                    <td class="d-block d-md-table-cell text-break">
                        <span class="d-md-none fw-bold">
                            <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_ANTES'); ?>
                        </span>
                        <?php echo nl2br($this->escape($linha['antes'])); ?>
                    </td>
                    <td class="d-block d-md-table-cell text-break">
                        <span class="d-md-none fw-bold">
                            <?php echo Text::_('COM_PROMETHEUS_AUDITORIA_COLUNA_DEPOIS'); ?>
                        </span>
                        <?php echo nl2br($this->escape($linha['depois'])); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
