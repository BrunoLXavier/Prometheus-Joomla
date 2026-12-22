<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Dica;

/**
 * Responder a delegação (mockup "Responder a delegação"): empresa, status, qualificação (resultado, área e natureza),
 * quem delegou e quando, e a carga de quem responde, já contando esta; cada rótulo com o seu ⓘ. Recusar pede o
 * motivo pelo diálogo.
 *
 * @var \Prometheus\Component\Delegacao\Administrator\View\Responder\HtmlView $this
 */
$r      = $this->resumo;
$quem   = (string) Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($r['delegouId'])->name;
$ficha  = 'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . (int) $r['prospeccaoId'];
$carga  = $this->execucao() ? 'COM_PROMETHEUS_DELEGACAO_RESUMO_CARGA_EXECUCAO'
    : 'COM_PROMETHEUS_DELEGACAO_RESUMO_CARGA';
$linhas = [
    'COM_PROMETHEUS_DELEGACAO_RESUMO_EMPRESA'      => $this->escape($r['empresa']),
    'COM_PROMETHEUS_DELEGACAO_RESUMO_STATUS'       => $this->escape($r['status']),
    'COM_PROMETHEUS_DELEGACAO_RESUMO_QUALIFICACAO' => $this->escape($r['qualificacao']),
    'COM_PROMETHEUS_DELEGACAO_RESUMO_DELEGADA_POR' => Text::sprintf(
        'COM_PROMETHEUS_DELEGACAO_QUEM_QUANDO',
        $this->escape($quem),
        DataNaTela::comHora($r['delegadaEm'])
    ),
    $carga                                         => $r['limite'] === null ? (string) (int) $r['carga']
        : Text::sprintf('COM_PROMETHEUS_DELEGACAO_CARGA_COM_ESTA', (int) $r['carga'], (int) $r['limite']),
];
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_delegacao'); ?>" method="post"
    name="adminForm" id="adminForm" class="form-validate">
    <div class="main-card p-3" data-prometheus-nome="<?php echo $this->escape($r['prospeccao']); ?>">
        <p>
            <a href="<?php echo Route::_($ficha); ?>"><?php echo $this->escape($r['prospeccao']); ?></a>
        </p>
        <dl class="row mb-0">
            <?php foreach ($linhas as $rotulo => $valor) : ?>
                <dt class="col-sm-3"><?php echo Text::_($rotulo) . Dica::html($rotulo); ?></dt>
                <dd class="col-sm-9"><?php echo $valor; ?></dd>
            <?php endforeach; ?>
        </dl>
        <?php if (!$r['pendente']) : ?>
            <div class="alert alert-info mt-3 mb-0">
                <?php echo Text::_('COM_PROMETHEUS_DELEGACAO_JA_RESPONDIDA'); ?>
            </div>
        <?php endif; ?>
        <input type="hidden" name="cid[]" value="<?php echo (int) $r['id']; ?>">
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php // Fora do formulário: o motivo vazio e obrigatório barraria o Aceitar; ele vai junto pelo atributo form. ?>
<?php echo DialogoDeMotivo::html([
    'recusar' => $this->execucao() ? 'COM_PROMETHEUS_DELEGACAO_RECUSAR_EXECUCAO' : 'COM_PROMETHEUS_DELEGACAO_RECUSAR',
]); ?>
