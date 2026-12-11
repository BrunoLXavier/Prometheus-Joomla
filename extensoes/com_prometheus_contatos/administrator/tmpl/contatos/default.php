<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;
use Prometheus\Component\Contatos\Administrator\Extension\ServicoDosContatos;

/** @var \Prometheus\Component\Contatos\Administrator\View\Contatos\HtmlView $this */

// No celular cada linha vira um cartão: as células empilham e o rótulo de cada uma aparece antes do valor.
$usuario    = $this->getCurrentUser();
$podeEditar = $usuario->authorise('core.edit', ContatosComponent::OPCAO);
$ordem      = $this->escape((string) $this->state->get('list.ordering'));
$direcao    = $this->escape((string) $this->state->get('list.direction'));
$ficha      = 'index.php?option=com_prometheus_contatos&task=contato.edit&id=';
$layouts    = JPATH_ADMINISTRATOR . '/components/com_prometheus_contatos/layouts';
$semValor   = Text::_('COM_PROMETHEUS_CONTATOS_SEM_VALOR');
// Escolha das colunas exibidas: o seletor nativo do Joomla, gravado no navegador por lista (ADR 0016).
$this->getDocument()->getWebAssetManager()->useScript('table.columns');
?>
<form action="<?php echo Route::_('index.php?option=com_prometheus_contatos&view=contatos'); ?>"
    method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_SEM_ITENS'); ?></div>
        <?php else : ?>
            <table class="table" id="contatoList">
                <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_TITULO'); ?></caption>
                <thead>
                    <tr class="d-none d-md-table-row">
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONTATOS_CAMPO_NOME_LABEL',
                                'a.nome',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONTATOS_CAMPO_EMPRESAS_LABEL',
                                'quantas_empresas',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONTATOS_CAMPO_EMAIL_LABEL',
                                'a.email',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONTATOS_CAMPO_FINALIDADE_LABEL',
                                'a.finalidade',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_(
                                'searchtools.sort',
                                'COM_PROMETHEUS_CONTATOS_COLUNA_SITUACAO',
                                'a.situacao',
                                $direcao,
                                $ordem
                            ); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $nome              = ServicoDosContatos::nome([
                        'id'       => (int) $item->id,
                        'nome'     => (string) $item->nome,
                        'situacao' => (string) $item->situacao,
                    ]);
                    $bloqueadoPorOutro = $item->checked_out && (int) $item->checked_out !== (int) $usuario->id;
                    $podeDesbloquear   = $usuario->authorise('core.manage', 'com_checkin') || !$bloqueadoPorOutro;
                    // Só leitura, sem bloqueio de edição, o anonimizado, o inativo (decisão 1B) e todo contato para
                    // quem não edita.
                    $abre              = !$podeEditar || $item->situacao !== 'ativo' || !$bloqueadoPorOutro;
                    $empresas          = array_map(
                        fn (array $e) => Referencia::link([
                            'nome'  => $e['empresa'] . ($e['cargo'] === '' ? '' : ' · ' . $e['cargo']),
                            'opcao' => 'com_prometheus_empresas',
                            'ficha' => 'empresa',
                            'id'    => (int) $e['id'],
                        ]),
                        $item->empresas
                    );
                    ?>
                    <tr class="d-block d-md-table-row" data-prometheus-nome="<?php echo $this->escape($nome); ?>">
                        <td class="d-block d-md-table-cell text-md-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $nome); ?>
                        </td>
                        <th scope="row" class="d-block d-md-table-cell">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_(
                                    'jgrid.checkedout',
                                    $i,
                                    $item->editor,
                                    $item->checked_out_time,
                                    'contatos.',
                                    $podeDesbloquear
                                ); ?>
                            <?php endif; ?>
                            <?php if ($abre) : ?>
                                <a href="<?php echo Route::_($ficha . (int) $item->id); ?>">
                                    <?php echo $this->escape($nome); ?>
                                </a>
                            <?php else : ?>
                                <?php echo $this->escape($nome); ?>
                            <?php endif; ?>
                        </th>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_EMPRESAS_LABEL'); ?>
                            </span>
                            <?php echo $empresas === []
                                ? $semValor
                                : implode('<br>', $empresas); ?>
                        </td>
                        <td class="d-block d-md-table-cell text-break">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_EMAIL_LABEL'); ?>
                            </span>
                            <?php echo $item->email === '' ? $semValor : $this->escape($item->email); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_FINALIDADE_LABEL'); ?>
                            </span>
                            <?php echo $item->finalidadeRotulo === ''
                                ? $semValor
                                : $this->escape($item->finalidadeRotulo); ?>
                        </td>
                        <td class="d-block d-md-table-cell">
                            <span class="d-md-none fw-bold">
                                <?php echo Text::_('COM_PROMETHEUS_CONTATOS_COLUNA_SITUACAO'); ?>
                            </span>
                            <?php echo LayoutHelper::render('situacao', ['situacao' => $item->situacao], $layouts); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
    </div>
    <?php echo DialogoDeMotivo::html(
        $this->anonimizavel ? ['anonimizar' => 'COM_PROMETHEUS_CONTATOS_ANONIMIZAR'] : [],
        Text::_('COM_PROMETHEUS_CONTATOS_AVISO_MOTIVO_SEM_DADO_PESSOAL')
    ); ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
