<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;

/**
 * Janela "Preencher" (mockup): os campos de uma seção da prospecção. Salvar grava e volta à ficha; Cancelar devolve o
 * bloqueio sem gravar. Em edição por outra pessoa, só para leitura e sem Salvar. Na apresentação, quando as percepções
 * foram gravadas, com a marca de atraso. Na prospecção encerrada, o aviso do que se edita (só as Observações; na
 * Aceita, também o contrato). Na Triagem, o aviso da decisão que encerra, que o script do componente põe abaixo do
 * campo e mostra. Na Solução técnica, o aviso da faixa máxima acima do ticket médio (RN-11), que o script põe antes do
 * Valor. No aceite, o aviso de que Aceita é status final, e o Salvar que grava e muda para Aceita de uma vez
 * (RF-ENC-003); no encerramento, o mesmo para Recusada, Desistência ou Não aderente, com a causa (RN-21, decisão 3A).
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao\HtmlView $this
 */
$acao = 'index.php?option=com_prometheus_prospeccoes&view=prospeccao&layout=secao&tmpl=component&secao='
    . $this->secao . '&id=' . (int) $this->item->id . ($this->para !== '' ? '&para=' . $this->para : '');
// O texto do Salvar quando a decisão encerra a prospecção; o script troca um pelo outro.
$encerrar = $this->decisaoQueEncerra ? ' data-prometheus-encerrar="'
    . $this->escape(Text::_('COM_PROMETHEUS_PROSPECCOES_SALVAR_E_ENCERRAR')) . '"' : '';
$encerram = implode(' ', ProspeccoesComponent::DECISOES_QUE_ENCERRAM);
$sugestoes = (string) json_encode(ProspeccoesComponent::CAUSA_SUGERIDA);
$nomeDoPara = $this->escape($this->nomeDoPara);
$salvar   = match ($this->secao) {
    'aceite'       => Text::_('COM_PROMETHEUS_PROSPECCOES_CONFIRMAR_ACEITE'),
    'encerramento' => Text::sprintf('COM_PROMETHEUS_PROSPECCOES_CONFIRMAR_ENCERRAMENTO', $nomeDoPara),
    default        => Text::_('JSAVE'),
};
$avisoFinal = $this->soLeitura ? '' : match ($this->secao) {
    'aceite'       => 'COM_PROMETHEUS_PROSPECCOES_ACEITE_AVISO',
    'encerramento' => 'COM_PROMETHEUS_PROSPECCOES_CONFIRMAR_AVISO',
    default        => '',
};
?>
<?php if ($avisoFinal !== '') : ?>
    <div class="alert alert-warning m-3 mb-0" role="status">
        <?php echo Text::_($avisoFinal); ?>
    </div>
<?php endif; ?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate p-3">
    <?php if ($this->avisoDoFinal !== '') : ?>
        <div class="alert alert-info" role="status">
            <?php echo Text::_($this->avisoDoFinal); ?>
        </div>
    <?php endif; ?>
    <?php echo $this->form->renderFieldset($this->secao); ?>
    <?php if ($this->secao === 'solucao_tecnica' && $this->ticket !== '') : ?>
        <div class="alert alert-warning<?php echo $this->acimaDoTicket ? '' : ' d-none'; ?>" role="status"
            data-prometheus-aviso-ticket="">
            <?php echo Text::sprintf('COM_PROMETHEUS_PROSPECCOES_TICKET_AVISO_JANELA', $this->escape($this->ticket)); ?>
        </div>
    <?php endif; ?>
    <?php if ($this->decisaoQueEncerra) : ?>
        <div class="alert alert-warning d-none" role="status" data-prometheus-aviso-decisao=""
            data-prometheus-encerram="<?php echo $this->escape($encerram); ?>"
            data-prometheus-sugestoes="<?php echo $this->escape($sugestoes); ?>">
            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_DECISAO_AVISO'); ?>
        </div>
    <?php endif; ?>
    <?php if ($this->percepcoesGravadas !== '') : ?>
        <p class="small"><?php echo $this->percepcoesGravadas; ?></p>
    <?php endif; ?>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!$this->soLeitura) : ?>
            <button type="submit" class="btn btn-primary" name="task" value="prospeccao.save"<?php echo $encerrar; ?>>
                <?php echo $salvar; ?>
            </button>
        <?php endif; ?>
        <button type="submit" class="btn btn-secondary" name="task" value="prospeccao.cancel" formnovalidate>
            <?php echo Text::_('JCANCEL'); ?>
        </button>
    </div>
    <?php echo $this->form->getInput('id'); ?>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
