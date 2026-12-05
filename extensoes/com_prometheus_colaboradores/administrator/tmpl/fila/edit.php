<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

/**
 * Reordenar a fila (mockup "Filas por área", decisão 4A): cada linha se arrasta (no computador) ou sobe e desce pelos
 * botões (no celular também); a ordem vai em ordem[], com a versão lida, e "Salvar nova ordem" pede o motivo. A
 * referência da ordem automática é a entrada ou a última designação, a mais recente das duas (fila.js).
 *
 * @var \Prometheus\Component\Colaboradores\Administrator\View\Fila\HtmlView $this
 */
$item     = $this->item;
$semValor = Text::_('COM_PROMETHEUS_COLABORADORES_SEM_VALOR');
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
            <?php foreach ($item->membros as $membro) :
                $referencia = max((string) $membro->entrada, (string) $membro->ultima_designacao);
                ?>
                <li class="list-group-item d-flex align-items-center gap-2" draggable="true"
                    data-referencia="<?php echo $this->escape($referencia); ?>"
                    data-nome="<?php echo $this->escape($membro->nome); ?>">
                    <span class="icon-ellipsis-v text-body-secondary d-none d-md-inline" aria-hidden="true"></span>
                    <span class="flex-grow-1 text-break">
                        <?php echo $this->escape($membro->nome); ?>
                        <span class="d-block small text-body-secondary">
                            <?php echo Text::_('COM_PROMETHEUS_COLABORADORES_COLUNA_ULTIMA_DESIGNACAO'); ?>:
                            <?php echo $membro->ultima_designacao === null
                                ? $semValor
                                : HTMLHelper::_('date', $membro->ultima_designacao, Text::_('DATE_FORMAT_LC4')); ?>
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
    <?php echo $this->form->getInput('id'); ?>
    <?php echo $this->form->renderControlFields(); ?>
</form>
<?php echo DialogoDeMotivo::html(['salvarOrdem' => 'COM_PROMETHEUS_COLABORADORES_SALVAR_ORDEM']); ?>
