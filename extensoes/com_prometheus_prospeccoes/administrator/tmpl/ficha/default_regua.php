<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\View\DadosDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * A régua das 7 etapas (RI-52, RI-10): no computador, uma faixa que quebra o texto e nunca rola; no celular, "Etapa N
 * de 7" com o nome, desde quando está nela, a barra e um botão por etapa feita. A etapa já feita abre na janela o que
 * se registrou nela. Na prospecção encerrada (RN-72), a etapa final tem o nome do status, e só são feitas as etapas de
 * que ela saiu (pelo histórico): a Não aderente da Triagem não passou pela Apresentação.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$etapas    = ProspeccoesComponent::ETAPAS;
$atual     = (int) array_search($this->prospeccao['etapa'], $etapas, true);
$total     = \count($etapas);
$encerrada = $this->encerrada();
$feita     = fn (int $k, string $etapa) => $k < $atual
    && (!$encerrada || isset($this->datas['saidas'][$etapa]));
$nomeDe    = fn (int $k, string $etapa) => $encerrada && $k === $atual
    ? Rotulos::status($this->prospeccao['status']) : Rotulos::etapa($etapa);
?>
<nav class="mb-3" aria-label="<?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_REGUA'); ?>">
    <p class="d-md-none mb-1">
        <?php echo Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_ETAPA_N_DE',
            $atual + 1,
            $total,
            $this->escape($nomeDe($atual, $etapas[$atual]))
        ); ?>
        <?php if ($this->desde() !== '') : ?>
            <span class="small">
                · <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_ETAPA_DESDE', $this->desde()); ?>
            </span>
        <?php endif; ?>
    </p>
    <progress class="d-md-none w-100" max="<?php echo $total; ?>" value="<?php echo $atual + 1; ?>"></progress>
    <ul class="d-md-none list-unstyled d-flex flex-wrap gap-1 mt-2 mb-0">
        <?php foreach (array_slice($etapas, 0, $atual, true) as $k => $etapa) :
            if (!$feita($k, $etapa) || !isset(DadosDaProspeccao::SECOES_DA_ETAPA[$etapa])) {
                continue;
            }
            ?>
            <li>
                <button type="button" class="btn btn-sm btn-success"
                    title="<?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VER_ETAPA'); ?>"
                    <?php echo $this->janela(
                        $this->pagina('etapa', '&etapa=' . $etapa),
                        Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_ETAPA', $k + 1, Rotulos::etapa($etapa))
                    ); ?>>
                    <?php echo $k + 1; ?> <?php echo $this->escape(Rotulos::etapa($etapa)); ?>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>
    <ol class="d-none d-md-flex list-unstyled gap-1 mb-0">
        <?php foreach ($etapas as $k => $etapa) :
            $nome = $this->escape($nomeDe($k, $etapa));
            $fez  = $feita($k, $etapa);
            $cor  = $fez ? 'bg-success text-white' : ($k === $atual ? 'bg-primary text-white fw-bold' : 'border');
            ?>
            <li class="flex-fill w-100 small p-2 rounded <?php echo $cor; ?>"
                <?php echo $k === $atual ? 'aria-current="step"' : ''; ?>>
                <?php if ($fez && isset(DadosDaProspeccao::SECOES_DA_ETAPA[$etapa])) : ?>
                    <button type="button" class="btn btn-link p-0 text-white text-start small"
                        title="<?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VER_ETAPA'); ?>"
                        <?php echo $this->janela(
                            $this->pagina('etapa', '&etapa=' . $etapa),
                            Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_ETAPA', $k + 1, Rotulos::etapa($etapa))
                        ); ?>>
                        <span class="fw-bold"><?php echo $k + 1; ?></span> <?php echo $nome; ?>
                    </button>
                <?php else : ?>
                    <span class="fw-bold"><?php echo $k + 1; ?></span> <?php echo $nome; ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
