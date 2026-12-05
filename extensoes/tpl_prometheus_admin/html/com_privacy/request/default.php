<?php

// Override de administrator/components/com_privacy/tmpl/request/default.php (Joomla 6.2.2), ADR 0015 e decisão 3D
// (PEN-208): a visão do pedido não dispara evento para os plugins privacy, então só aqui o pedido de remoção ainda não
// concluído mostra, antes do clique, quantos contatos do Prometheus serão anonimizados. Sem o com_prometheus_contatos,
// nada aparece. Para os checks do repositório: o tipo do pedido sai pela chave inteira (o verificar-idiomas não confere
// chave montada) e as linhas longas foram quebradas (PSR-12); o resto é o original.

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\Actionlogs\Administrator\Helper\ActionlogsHelper;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosService;

/** @var \Joomla\Component\Privacy\Administrator\View\Request\HtmlView $this */

/** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')
    ->useScript('form.validate');

// Pendente (0) ou confirmado (1): concluído (2) e inválido (-1) não anonimizam mais nada.
$contatos = null;

if ($this->item->request_type === 'remove' && \in_array((int) $this->item->status, [0, 1], true)) {
    $app = Factory::getApplication();

    try {
        $servico = $app->bootComponent('com_prometheus_contatos');
    } catch (\Throwable) {
        $servico = null;
    }

    if ($servico instanceof ContatosService) {
        $contatos = \count($servico->porEmail((string) $this->item->email));
        // O idioma do template só carrega quando a página é montada, depois do componente.
        $app->getLanguage()->load('tpl_prometheus_admin', JPATH_ADMINISTRATOR . '/templates/prometheus_admin');
    }
}
?>
<form action="<?php echo Route::_('index.php?option=com_privacy&view=request&id=' . (int) $this->item->id); ?>"
    method="post" name="adminForm" id="item-form" class="form-validate">
    <div class="row mt-3">
        <div class="col-12 col-md-4 mb-3">
            <div class="card">
                <h3 class="card-header"><?php echo Text::_('COM_PRIVACY_HEADING_REQUEST_INFORMATION'); ?></h3>
                <div class="card-body">
                    <dl class="dl-horizontal">
                        <dt><?php echo Text::_('JGLOBAL_EMAIL'); ?>:</dt>
                        <dd><?php echo $this->item->email; ?></dd>

                        <dt><?php echo Text::_('JSTATUS'); ?>:</dt>
                        <dd><?php echo HTMLHelper::_('privacy.statusLabel', $this->item->status); ?></dd>

                        <dt><?php echo Text::_('COM_PRIVACY_FIELD_REQUEST_TYPE_LABEL'); ?>:</dt>
                        <dd>
                            <?php echo Text::_($this->item->request_type === 'remove'
                                ? 'COM_PRIVACY_HEADING_REQUEST_TYPE_TYPE_REMOVE'
                                : 'COM_PRIVACY_HEADING_REQUEST_TYPE_TYPE_EXPORT'); ?>
                        </dd>

                        <dt><?php echo Text::_('COM_PRIVACY_FIELD_REQUESTED_AT_LABEL'); ?>:</dt>
                        <dd>
                            <?php echo HTMLHelper::_(
                                'date',
                                $this->item->requested_at,
                                Text::_('DATE_FORMAT_LC6')
                            ); ?>
                        </dd>
                    </dl>
                </div>
            </div>
            <?php if ($contatos !== null) : ?>
                <div class="card mt-3">
                    <h3 class="card-header"><?php echo Text::_('TPL_PROMETHEUS_ADMIN_PRIVACIDADE_REMOCAO'); ?></h3>
                    <div class="card-body">
                        <p class="mb-2"><?php echo Text::_('TPL_PROMETHEUS_ADMIN_PRIVACIDADE_CONTATOS'); ?></p>
                        <div class="alert alert-info mb-0" role="status">
                            <?php echo Text::plural('TPL_PROMETHEUS_ADMIN_PRIVACIDADE_N_CONTATOS', $contatos); ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-12 col-md-8 mb-3">
            <div class="card">
                <h3 class="card-header"><?php echo Text::_('COM_PRIVACY_HEADING_ACTION_LOG'); ?></h3>
                <div class="card-body">
                    <?php if (empty($this->actionlogs)) : ?>
                        <div class="alert alert-info">
                            <span class="icon-info-circle" aria-hidden="true"></span>
                            <span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
                            <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
                        </div>
                    <?php else : ?>
                        <table class="table">
                            <caption class="visually-hidden">
                                <?php echo Text::_('COM_PRIVACY_HEADING_ACTION_LOG'); ?>
                            </caption>
                            <thead>
                                <th scope="col">
                                    <?php echo Text::_('COM_ACTIONLOGS_ACTION'); ?>
                                </th>
                                <th scope="col">
                                    <?php echo Text::_('COM_ACTIONLOGS_DATE'); ?>
                                </th>
                                <th scope="col">
                                    <?php echo Text::_('COM_ACTIONLOGS_NAME'); ?>
                                </th>
                            </thead>
                            <tbody>
                                <?php foreach ($this->actionlogs as $i => $item) : ?>
                                    <tr class="row<?php echo $i % 2; ?>">
                                        <th scope="row">
                                            <?php echo ActionlogsHelper::getHumanReadableLogMessage($item); ?>
                                        </th>
                                        <td>
                                            <?php echo HTMLHelper::_(
                                                'date',
                                                $item->log_date,
                                                Text::_('DATE_FORMAT_LC6')
                                            ); ?>
                                        </td>
                                        <td>
                                            <?php echo $item->name; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif;?>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="" />
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
