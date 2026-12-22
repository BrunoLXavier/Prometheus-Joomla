<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

/**
 * Reordenar a fila (mockup "Filas por área", decisão 4A): cada linha se arrasta (no computador) ou sobe e desce pelos
 * botões (no celular também); a ordem vai em ordem[], com a versão lida, e "Salvar nova ordem" pede o motivo, com o
 * resumo de quem mudou de posição. A posição de cada um na ordem automática vem do servidor (Fila::automatica()).
 * Com a ordem igual à automática, antes do motivo, a tela pergunta se a fixa como ajuste manual (fixar=1) ou se
 * volta à automática (decisão 9C).
 *
 * @var \Prometheus\Component\Colaboradores\Administrator\View\Fila\HtmlView $this
 */
$item     = $this->item;
$acao     = 'index.php?option=com_prometheus_colaboradores&view=fila&layout=edit&id=' . (int) $item->id;
$botoes   = [
    'subir'  => ['icon-arrow-up', 'COM_PROMETHEUS_COLABORADORES_SUBIR', 'COM_PROMETHEUS_COLABORADORES_SUBIR_NOME'],
    'descer' => ['icon-arrow-down', 'COM_PROMETHEUS_COLABORADORES_DESCER', 'COM_PROMETHEUS_COLABORADORES_DESCER_NOME'],
];
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <div class="main-card p-3">
        <p><?php echo Text::_('COM_PROMETHEUS_COLABORADORES_REORDENAR_AJUDA'); ?></p>
        <ol class="list-group list-group-numbered mb-3" data-prometheus-fila>
            <?php foreach ($item->membros as $membro) : ?>
                <li class="list-group-item d-flex align-items-center gap-2" draggable="true"
                    data-automatica="<?php echo (int) $membro->automatica; ?>"
                    data-nome="<?php echo $this->escape($membro->nome); ?>">
                    <span class="icon-ellipsis-v text-body-secondary d-none d-md-inline" aria-hidden="true"></span>
                    <span class="flex-grow-1 text-break">
                        <?php echo $this->escape($membro->nome); ?>
                        <span class="d-block small text-body-secondary">
                            <?php echo Text::_('COM_PROMETHEUS_COLABORADORES_COLUNA_ULTIMA_DESIGNACAO'); ?>:
                            <?php echo $membro->ultima_designacao === null
                                ? Text::_('COM_PROMETHEUS_COLABORADORES_NUNCA')
                                : DataNaTela::diaDoInstante($membro->ultima_designacao); ?>
                        </span>
                    </span>
                    <?php foreach ($botoes as $botao => [$icone, $rotulo, $comNome]) : ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm"
                            data-prometheus-<?php echo $botao; ?>
                            aria-label="<?php echo Text::sprintf($comNome, $this->escape($membro->nome)); ?>">
                            <span class="<?php echo $icone; ?>" aria-hidden="true"></span>
                            <span class="d-none d-md-inline"><?php echo Text::_($rotulo); ?></span>
                        </button>
                    <?php endforeach; ?>
                    <input type="hidden" name="ordem[]" value="<?php echo (int) $membro->colaborador_id; ?>">
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="visually-hidden" aria-live="polite" data-prometheus-anuncio></p>
    </div>
    <span data-prometheus-nome="<?php echo $this->escape($this->nome); ?>">
        <input type="hidden" name="cid[]" value="<?php echo (int) $item->id; ?>">
    </span>
    <input type="hidden" name="versao" value="<?php echo (int) $item->versao; ?>">
    <input type="hidden" name="fixar" value="0">
    <?php echo $this->form->getInput('id'); ?>
    <?php echo $this->form->renderControlFields(); ?>
</form>
<?php echo DialogoDeMotivo::html(['salvarOrdem' => 'COM_PROMETHEUS_COLABORADORES_SALVAR_ORDEM']); ?>
<?php
$escolha = fn (string $rotulo, string $classe, int $fixar) => '<button type="button" class="btn ' . $classe
    . '" data-prometheus-fixar="' . $fixar . '">' . Text::_($rotulo) . '</button>';

echo HTMLHelper::_(
    'bootstrap.renderModal',
    'prometheus-fila-igual',
    [
        'title'    => Text::_('COM_PROMETHEUS_COLABORADORES_ORDEM_IGUAL_TITULO'),
        'modalCss' => 'modal-dialog-centered',
        'footer'   => '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . Text::_('JCANCEL')
            . '</button>' . $escolha('COM_PROMETHEUS_COLABORADORES_FIXAR_ORDEM', 'btn-outline-primary', 1)
            . $escolha('COM_PROMETHEUS_COLABORADORES_MANTER_AUTOMATICA', 'btn-primary', 0),
    ],
    '<div class="p-3"><p>'
        . Text::sprintf('COM_PROMETHEUS_COLABORADORES_ORDEM_IGUAL_EXPLICACAO', $this->escape($this->nome)) . '</p>'
        . '<p class="mb-0">' . Text::_('COM_PROMETHEUS_COLABORADORES_ORDEM_IGUAL_PERGUNTA') . '</p></div>'
);
