<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;

/**
 * Os dados da prospecção seção por seção, só para leitura (a janela "Dados da prospecção", a da etapa já feita e a
 * consulta de outro componente). Os valores chegam escapados (DadosDaProspeccao). Com `editar`, cada seção de
 * `editaveis` (todas, sem ela) tem o Editar, que troca a janela pelos campos dela (a tarefa faz o check-out).
 *
 * @var array{dados: array<string, list<array{string, string}>>, secoes: list<string>, editar: string,
 *            editaveis?: list<string>} $displayData
 */
$editar    = $displayData['editar'];
$editaveis = $displayData['editaveis'] ?? $displayData['secoes'];
$links     = [];

foreach ($displayData['secoes'] as $secao) {
    $links[$secao] = $editar === '' || !\in_array($secao, $editaveis, true) ? '' : htmlspecialchars(
        Route::_($editar . '&secao=' . $secao . '&tmpl=component', false),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<?php foreach ($displayData['secoes'] as $secao) : ?>
    <section class="mb-3">
        <h3 class="h6 d-flex flex-wrap align-items-center gap-2 border-bottom pb-1">
            <span class="flex-fill">
                <?php echo Text::_(ChavesDosTextos::SECOES[$secao] ?? $secao); ?>
            </span>
            <?php if ($links[$secao] !== '') : ?>
                <a class="btn btn-sm btn-secondary" href="<?php echo $links[$secao]; ?>">
                    <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_EDITAR'); ?>
                </a>
            <?php endif; ?>
        </h3>
        <dl class="row mb-0">
            <?php foreach ($displayData['dados'][$secao] ?? [] as [$rotulo, $valor]) : ?>
                <dt class="col-12 col-md-4"><?php echo Text::_($rotulo) . Dica::html($rotulo); ?></dt>
                <dd class="col-12 col-md-8"><?php echo $valor; ?></dd>
            <?php endforeach; ?>
        </dl>
    </section>
<?php endforeach; ?>
