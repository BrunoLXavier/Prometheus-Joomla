<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Regras\Administrator\Model\DispensasModel;

/**
 * Situação da dispensa na lista: a pílula com o rótulo do domínio situacao_dispensa e, na encerrada, quem encerrou,
 * quando e o motivo, ou que o registro saiu da etapa (o encerramento sem motivo).
 *
 * @var array{item: \stdClass} $displayData
 */
$item   = $displayData['item'];
$fonte  = Fontes::dosCampos();
$rotulo = $fonte === null ? (string) $item->situacao : $fonte->rotulo('situacao_dispensa', (string) $item->situacao);
$ativa  = $item->situacao === DispensasModel::ATIVA;
?>
<div>
<span class="badge <?php echo $ativa ? 'bg-success' : 'bg-secondary'; ?>">
    <?php echo htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8'); ?>
</span>
<?php if (!$ativa && $item->encerrada_em !== null) : ?>
    <div class="small">
        <?php echo Text::sprintf(
            'COM_PROMETHEUS_REGRAS_ENCERRADA_POR_EM',
            htmlspecialchars((string) $item->quem_encerrou, ENT_QUOTES, 'UTF-8'),
            HTMLHelper::_('date', $item->encerrada_em, Text::_('DATE_FORMAT_LC5'))
        ); ?>
        <?php echo $item->motivo_encerramento === null
            ? Text::_('COM_PROMETHEUS_REGRAS_ENCERRADA_PELA_ETAPA')
            : htmlspecialchars((string) $item->motivo_encerramento, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>
</div>
