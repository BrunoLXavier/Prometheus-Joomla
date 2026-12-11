<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Demandas\Administrator\View\Rotulos;

/**
 * A versão publicada ou arquivada, só para consulta: cada pergunta com a ajuda, o papel e as opções com sigla e pontos.
 *
 * @var \Prometheus\Component\Demandas\Administrator\View\Versao\HtmlView $this
 */
?>
<div class="main-card p-3">
    <?php foreach ($this->versao['perguntas'] as $n => $pergunta) : ?>
        <section class="card mb-3" aria-labelledby="prometheus-pergunta-<?php echo $n + 1; ?>">
            <div class="card-body">
                <h2 class="h5" id="prometheus-pergunta-<?php echo $n + 1; ?>">
                    <?php echo ($n + 1) . '. ' . $this->escape($pergunta->enunciado); ?>
                    <?php if ($pergunta->papel !== '') : ?>
                        <span class="badge bg-info text-dark">
                            <?php echo $this->escape(Rotulos::valor('papel_da_pergunta', $pergunta->papel)); ?>
                        </span>
                    <?php endif; ?>
                </h2>
                <?php if ($pergunta->ajuda !== '') : ?>
                    <p class="small text-body-secondary"><?php echo $this->escape($pergunta->ajuda); ?></p>
                <?php endif; ?>
                <table class="table table-sm mb-0">
                    <thead>
                        <tr class="d-none d-md-table-row">
                            <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_COLUNA_OPCAO'); ?></th>
                            <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_DEMANDAS_COLUNA_PONTOS'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pergunta->opcoes as $opcao) :
                        $pontos = array_map(
                            fn ($p) => Text::_(Rotulos::NOMES[$p->dimensao] ?? $p->dimensao) . ': '
                                . Rotulos::valor(Rotulos::DIMENSOES[$p->dimensao] ?? '', $p->resultado)
                                . ' ' . $p->pontos,
                            $opcao->pontos
                        );
                        ?>
                        <tr class="d-block d-md-table-row">
                            <td class="d-block d-md-table-cell">
                                <?php if ($opcao->sigla !== '') : ?>
                                    <span class="badge bg-secondary"><?php echo $this->escape($opcao->sigla); ?></span>
                                <?php endif; ?>
                                <?php echo $this->escape($opcao->texto); ?>
                            </td>
                            <td class="d-block d-md-table-cell small">
                                <?php echo $pontos === [] ? '—' : $this->escape(implode(' · ', $pontos)); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
</div>
