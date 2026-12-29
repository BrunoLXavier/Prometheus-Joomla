<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Janela "Handoff" (mockup, RN-40): quantos itens estão marcados e a lista com "Feito em", "Por" e, para quem marca,
 * Marcar (abre a data e a observação abaixo da lista) ou Desmarcar (o diálogo do motivo). Lista embutida numa janela:
 * sem seleção, em cartões no celular. Quem não marca vê só a lista.
 * O Marcar não usa a validação do navegador (formnovalidate): a data vazia volta pelo servidor, com a mensagem.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$itens    = $this->itensDoHandoff;
$marcados = \count(array_filter($itens, fn (array $i) => $i['data'] !== ''));
$colunas  = ['COM_PROMETHEUS_PROSPECCOES_COLUNA_ITEM', 'COM_PROMETHEUS_PROSPECCOES_COLUNA_FEITO_EM',
    'COM_PROMETHEUS_PROSPECCOES_COLUNA_POR'];
$id       = $this->prospeccao['id'];
$tarefa   = fn (string $t) => Route::_(
    'index.php?option=com_prometheus_prospeccoes' . ($t === '' ? '' : '&task=prospeccao.' . $t) . '&id=' . $id
);
$rotuloDe = array_column($itens, 'rotulo', 'codigo');
$sem      = Text::_('COM_PROMETHEUS_PROSPECCOES_SEM_VALOR');
?>
<div class="p-3">
    <form action="<?php echo $tarefa(''); ?>" method="post" name="adminForm" id="adminForm">
        <p class="small">
            <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_HANDOFF_TEXTO', $marcados, \count($itens)); ?>
        </p>
        <table class="table">
            <thead>
                <tr class="d-none d-md-table-row">
                    <?php foreach ($colunas as $coluna) : ?>
                        <th scope="col"><?php echo Dica::coluna($coluna); ?></th>
                    <?php endforeach; ?>
                    <td></td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itens as $item) :
                    $marcado = $item['data'] !== '';
                    $marcar  = Route::_(
                        $this->pagina('handoff', '&marcar=' . $item['codigo']) . '&tmpl=component',
                        false
                    );
                    ?>
                    <tr class="d-block d-md-table-row">
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php echo $this->escape($item['rotulo']); ?>
                            <?php if ($item['observacao'] !== '') : ?>
                                <span class="d-block small fw-normal text-body-secondary text-break">
                                    <?php echo $this->escape($item['observacao']); ?>
                                </span>
                            <?php endif; ?>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold"><?php echo Text::_($colunas[1]); ?></span>
                            <?php echo $this->escape($marcado ? $item['data'] : $sem); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold"><?php echo Text::_($colunas[2]); ?></span>
                            <?php echo $this->escape($marcado ? $item['por'] : $sem); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <?php if ($this->podeHandoff && $marcado) : ?>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-prometheus-desmarcar="<?php echo $this->escape($item['codigo']); ?>">
                                    <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_DESMARCAR'); ?>
                                </button>
                            <?php elseif ($this->podeHandoff) : ?>
                                <a class="btn btn-sm btn-primary" href="<?php echo $this->escape($marcar); ?>">
                                    <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_MARCAR'); ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <input type="hidden" name="task" value="">
        <input type="hidden" name="item" value="" data-prometheus-item-desmarcado="">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php if ($this->podeHandoff) : ?>
        <?php echo DialogoDeMotivo::html(['desmarcarHandoff' => 'COM_PROMETHEUS_PROSPECCOES_DESMARCAR']); ?>
    <?php endif; ?>
    <?php if ($this->marcar !== '' && $this->form !== null) :
        $this->getDocument()->getWebAssetManager()->useScript('form.validate');
        $voltar = Route::_($this->pagina('handoff') . '&tmpl=component', false);
        ?>
        <section class="card mt-3" aria-labelledby="prometheus-marcar">
            <div class="card-body">
                <h3 class="h6" id="prometheus-marcar">
                    <?php echo $this->escape(Text::sprintf(
                        'COM_PROMETHEUS_PROSPECCOES_MARCAR_ITEM',
                        $rotuloDe[$this->marcar] ?? $this->marcar
                    )); ?>
                </h3>
                <form action="<?php echo $tarefa('marcarHandoff'); ?>" method="post" class="form-validate"
                    id="prometheus-form-marcar">
                    <?php echo $this->form->renderFieldset('handoff'); ?>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-secondary" href="<?php echo $this->escape($voltar); ?>">
                            <?php echo Text::_('JCANCEL'); ?>
                        </a>
                        <button type="submit" class="btn btn-primary" formnovalidate>
                            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_MARCAR'); ?>
                        </button>
                    </div>
                    <?php echo HTMLHelper::_('form.token'); ?>
                </form>
            </div>
        </section>
    <?php endif; ?>
</div>
