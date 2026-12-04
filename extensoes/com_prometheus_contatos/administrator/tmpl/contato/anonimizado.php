<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

/**
 * Contato anonimizado (mockup "Contato anonimizado", RD-04): só leitura, sem posse nem Salvar. Quando, por quem e por
 * que foi anonimizado; o nome neutro, os campos vazios e as empresas a que continua ligado, sem cargo.
 *
 * @var \Prometheus\Component\Contatos\Administrator\View\Contato\HtmlView $this
 */
$item     = $this->item;
$layouts  = JPATH_ADMINISTRATOR . '/components/com_prometheus_contatos/layouts';
$quem     = $this->nomeDoUsuario((int) $item->anonimizado_by) ?? '';
$semValor = Text::_('COM_PROMETHEUS_CONTATOS_SEM_VALOR');
$servico  = Factory::getApplication()->bootComponent('com_prometheus_empresas');
$acao     = 'index.php?option=com_prometheus_contatos&view=contato&layout=edit&id=' . (int) $item->id;
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form">
    <div class="main-card p-3">
        <div class="alert alert-info">
            <?php echo Text::sprintf(
                'COM_PROMETHEUS_CONTATOS_ANONIMIZADO_EM_POR',
                HTMLHelper::_('date', $item->anonimizado, Text::_('DATE_FORMAT_LC2')),
                $this->escape($quem),
                $this->escape((string) $item->motivo_anonimizacao)
            ); ?>
        </div>
        <div class="row">
            <div class="col-12 col-lg-8">
                <dl class="row">
                    <dt class="col-12 col-md-3"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_NOME_LABEL'); ?></dt>
                    <dd class="col-12 col-md-9"><?php echo $this->escape($this->nomeAnonimizado()); ?></dd>
                    <dt class="col-12 col-md-3"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_EMAIL_LABEL'); ?></dt>
                    <dd class="col-12 col-md-9"><?php echo $semValor; ?></dd>
                    <dt class="col-12 col-md-3">
                        <?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_TELEFONE_LABEL'); ?>
                    </dt>
                    <dd class="col-12 col-md-9"><?php echo $semValor; ?></dd>
                    <dt class="col-12 col-md-3">
                        <?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_FINALIDADE_LABEL'); ?>
                    </dt>
                    <dd class="col-12 col-md-9"><?php echo $semValor; ?></dd>
                </dl>
                <h2 class="h5"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_EMPRESAS_LABEL'); ?></h2>
                <?php if ($item->empresas === []) : ?>
                    <p><?php echo $semValor; ?></p>
                <?php endif; ?>
                <ul class="list-group mb-3">
                    <?php foreach ($item->empresas as $ligacao) :
                        $empresa = $servico instanceof EmpresasService
                            ? $servico->empresa($ligacao['empresa_id'])
                            : null;
                        ?>
                        <li class="list-group-item">
                            <?php echo $empresa === null
                                ? '#' . (int) $ligacao['empresa_id']
                                : $this->escape(trim($empresa['sigla'] . ' · ' . $empresa['razaoSocial'], ' ·')); ?>
                            <span class="text-muted"><?php echo $semValor; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-12 col-lg-4">
                <?php echo LayoutHelper::render('registro', ['view' => $this], $layouts); ?>
            </div>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
