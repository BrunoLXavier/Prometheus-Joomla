<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Biblioteca\Joomla\Tela\SimNao;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * Janela "Empresas" (mockup): a principal e as vinculadas, com o papel; "Vincular empresa" abre a seção Empresas.
 * Empresa sem papel leva o "Preencher" da seção onde ele se grava (a da principal, Empresa; a das vinculadas,
 * Empresas): é aqui que o "Preencher" do papel de cada empresa, no quadro da etapa 4, chega. Lista embutida numa
 * janela: sem seleção, em cartões no celular.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$linhas = [['empresa_id' => $this->prospeccao['empresaId'], 'papel' => (string) $this->item->papel_principal,
    'principal' => true]];

foreach ((array) $this->item->empresas as $empresa) {
    $linhas[] = $empresa + ['principal' => false];
}

$colunas = ['COM_PROMETHEUS_PROSPECCOES_COLUNA_EMPRESA', 'COM_PROMETHEUS_PROSPECCOES_COLUNA_PAPEL',
    'COM_PROMETHEUS_PROSPECCOES_COLUNA_PRINCIPAL'];
$vincular = Route::_($this->secao('empresas') . '&tmpl=component', false);
$papelDa  = fn (bool $principal) => Route::_(
    $this->secao($principal ? 'empresa' : 'empresas') . '&tmpl=component',
    false
);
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
            <?php foreach ($linhas as $linha) :
                $id = (int) $linha['empresa_id'];
                ?>
                <tr class="d-block d-md-table-row">
                    <th scope="row" class="d-block d-md-table-cell">
                        <?php echo Referencia::link([
                            'nome'   => Rotulos::nomeDaEmpresa($id),
                            'opcao'  => 'com_prometheus_empresas',
                            'ficha'  => 'empresa',
                            'id'     => $id,
                            'janela' => true,
                        ]); ?>
                    </th>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold"><?php echo Text::_($colunas[1]); ?></span>
                        <?php echo $this->escape(Rotulos::valor('papel_organizacao', (string) $linha['papel'])
                            ?: Text::_('COM_PROMETHEUS_PROSPECCOES_SEM_VALOR')); ?>
                        <?php if ($this->edita && (string) $linha['papel'] === '') : ?>
                            <a class="btn btn-sm btn-primary ms-2"
                                href="<?php echo $this->escape($papelDa($linha['principal'])); ?>">
                                <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_PREENCHER'); ?>
                            </a>
                        <?php endif; ?>
                    </td>
                    <td class="d-block d-md-table-cell">
                        <span class="d-md-none fw-bold"><?php echo Text::_($colunas[2]); ?></span>
                        <?php echo SimNao::texto((bool) $linha['principal']); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($this->edita) : ?>
        <a class="btn btn-primary" href="<?php echo $this->escape($vincular); ?>">
            <?php echo Text::_('COM_PROMETHEUS_PROSPECCOES_VINCULAR_EMPRESA'); ?>
        </a>
    <?php endif; ?>
</div>
