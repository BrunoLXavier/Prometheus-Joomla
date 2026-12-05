<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\DialogoDeMotivo;

/**
 * Ficha das Empresas em duas colunas, como no mockup (empilhadas no celular): aba Dados com o formulário (o HTML que
 * a tela da ficha monta, ou os campos nas linhas dadas) e, ao lado, o quadro "Registro" (ou o lateral do registro
 * novo); as abas próprias da ficha e as que as outras extensões acrescentam. O inativo, só para leitura, tem no alto o
 * aviso de quem o inativou, quando e por quê. Com Inativar ou Reativar na barra, o registro vai como o cid[] marcado da
 * lista e o diálogo pede o motivo; o diálogo fica fora do formulário, senão o motivo obrigatório e vazio barra a
 * validação do Salvar.
 *
 * @var array{view: \Prometheus\Component\Empresas\Administrator\View\FichaDoCadastro, ficha: string,
 *            dados?: string, linhas?: list<list<string>>,
 *            abas?: list<array{chave: string, titulo: string, html: string}>, registro?: array<string, mixed>,
 *            lateral?: string} $displayData
 */
$visao = $displayData['view'];
$item  = $visao->item;
$acao  = 'index.php?option=com_prometheus_empresas&view=' . $displayData['ficha'] . '&layout=edit&id='
    . (int) $item->id;
?>
<form action="<?php echo Route::_($acao); ?>" method="post" name="adminForm" id="item-form" class="form-validate">
    <?php if ($visao->soLeitura) : ?>
        <div class="alert alert-info" role="status"><?php echo $visao->avisoDoInativo(); ?></div>
    <?php endif; ?>
    <div class="main-card">
        <?php echo HTMLHelper::_(
            'uitab.startTabSet',
            'fichaAbas',
            ['active' => 'dados', 'recall' => true, 'breakpoint' => 768]
        ); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', 'dados', Text::_('COM_PROMETHEUS_EMPRESAS_ABA_DADOS')); ?>
        <div class="row">
            <div class="col-12 col-lg-8">
                <?php echo $displayData['dados'] ?? LayoutHelper::render(
                    'campos',
                    ['form' => $visao->form, 'linhas' => $displayData['linhas'] ?? []],
                    __DIR__
                ); ?>
            </div>
            <div class="col-12 col-lg-4">
                <?php if (!empty($item->id)) : ?>
                    <?php echo LayoutHelper::render(
                        'registro',
                        ['view' => $visao] + ($displayData['registro'] ?? []),
                        __DIR__
                    ); ?>
                <?php else : ?>
                    <?php echo $displayData['lateral'] ?? ''; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php foreach ($displayData['abas'] ?? [] as $aba) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba['chave'], $aba['titulo']); ?>
            <?php echo $aba['html']; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php foreach ($visao->abas as $aba) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'fichaAbas', $aba->chave, Text::_($aba->titulo)); ?>
            <?php // O addTab escapa o título; a chave só aceita [a-z0-9_] e o HTML vem escapado pela extensão dona. ?>
            <?php echo $aba->html; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>
    <?php if ($visao->comMotivo) : ?>
        <span data-prometheus-nome="<?php echo $visao->escape($visao->nomeDoRegistro()); ?>">
            <input type="hidden" name="cid[]" value="<?php echo (int) $item->id; ?>">
        </span>
    <?php endif; ?>
    <?php echo $visao->form->renderControlFields(); ?>
</form>
<?php echo $visao->comMotivo ? DialogoDeMotivo::html() : ''; ?>
