<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AvaliacaoNaTela;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * Janela "Temperatura" (mockup): as seis questões da avaliação, a resposta e os pontos de cada uma, o resultado com a
 * conta e quando foi calculado. A temperatura nunca se escolhe; só o Líder da prospecção responde às questões
 * ("Responder às questões"), e o cálculo se refaz ao gravar; os outros veem a avaliação só para leitura, com o nome
 * de quem responde. Lista embutida numa janela: sem seleção, em cartões no celular.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$item    = $this->item;
$colunas = ['COM_PROMETHEUS_PROSPECCOES_COLUNA_QUESTAO', 'COM_PROMETHEUS_PROSPECCOES_COLUNA_RESPOSTA',
    'COM_PROMETHEUS_PROSPECCOES_COLUNA_PONTOS'];
$valor   = (string) ($item->temperatura ?? '');
$conta   = AvaliacaoNaTela::conta($item);
$quando  = AvaliacaoNaTela::quando($item);
$avaliar = Route::_($this->secao('temperatura') . '&tmpl=component', false);
// Rótulo => valor em HTML, já escapado.
$resumo  = ['COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_RESULTADO' => $valor === ''
    ? Text::_('COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_VAZIA')
    : (AvaliacaoNaTela::quente($valor) ? '<span class="badge bg-success">' : '<span class="badge bg-secondary">')
        . $this->escape(Rotulos::valor('temperatura', $valor)) . '</span>'];

if ($conta !== '') {
    $resumo['COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_PONTOS'] = $this->escape($conta);
}

if ($quando !== '') {
    $resumo['COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_AVALIADA'] = $this->escape($quando);
}

if (!$this->ehLider) {
    $resumo['COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_QUEM_RESPONDE'] = $this->escape(Text::sprintf(
        'COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_QUEM_RESPONDE_VALOR',
        Rotulos::colaborador((int) $this->prospeccao['liderId'])
    ));
}
?>
<div class="p-3">
    <table class="table">
        <thead>
            <tr class="d-none d-md-table-row">
                <?php foreach ($colunas as $coluna) : ?>
                    <th scope="col"><?php echo Dica::coluna($coluna); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach (AvaliacaoNaTela::respostas($item) as $linha) : ?>
                <tr class="d-block d-md-table-row">
                    <th scope="row" class="d-block d-md-table-cell"><?php echo $this->escape($linha['questao']); ?></th>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold"><?php echo Text::_($colunas[1]); ?></span>
                        <?php echo $this->escape($linha['resposta']); ?>
                    </td>
                    <td class="d-block d-md-table-cell text-md-end">
                        <span class="d-md-none fw-bold"><?php echo Text::_($colunas[2]); ?></span>
                        <?php echo $this->escape($linha['pontos']); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <dl class="row mb-3">
        <?php foreach ($resumo as $rotulo => $valorEmHtml) : ?>
            <dt class="col-12 col-md-3"><?php echo Text::_($rotulo) . Dica::html($rotulo); ?></dt>
            <dd class="col-12 col-md-9"><?php echo $valorEmHtml; ?></dd>
        <?php endforeach; ?>
    </dl>
    <?php if ($this->edita && !$this->encerrada() && $this->ehLider) : ?>
        <a class="btn btn-primary" href="<?php echo $this->escape($avaliar); ?>">
            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_RESPONDER_TEMPERATURA'); ?>
        </a>
    <?php endif; ?>
</div>
