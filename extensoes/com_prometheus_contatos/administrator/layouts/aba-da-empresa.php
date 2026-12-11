<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;

/**
 * Aba Contatos da ficha da empresa (mockup "Ficha: contatos"): "Novo contato" e "Vincular contato existente" na empresa
 * ativa, e os contatos ligados, com o cargo na empresa; o nome abre a consulta do contato na janela (ADR 0018), com
 * "Abrir como página" para a ficha dele. O anonimizado aparece sem link, sem cargo nem e-mail. No celular cada linha
 * vira um cartão.
 *
 * @var array{contatos: list<array{id: int, nome: string, cargo: string, email: string, situacao: string}>,
 *            abrir: \Closure(int): string, novo: string,
 *            vincular: array{form: \Joomla\CMS\Form\Form, acao: string}|null} $displayData
 */
$escapar  = fn (string $texto) => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$vincular = $displayData['vincular'];
$semValor = Text::_('COM_PROMETHEUS_CONTATOS_SEM_VALOR');
?>
<?php if ($displayData['novo'] !== '' || $vincular !== null) : ?>
    <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
        <?php if ($displayData['novo'] !== '') : ?>
            <a class="btn btn-primary" href="<?php echo $escapar($displayData['novo']); ?>">
                <span class="icon-plus" aria-hidden="true"></span>
                <?php echo Text::_('COM_PROMETHEUS_CONTATOS_NOVO_CONTATO'); ?>
            </a>
        <?php endif; ?>
        <?php if ($vincular !== null) : ?>
            <div class="flex-grow-1"><?php echo $vincular['form']->renderField('contato_id'); ?></div>
            <div><?php echo $vincular['form']->renderField('cargo'); ?></div>
            <div class="mb-3">
                <button type="button" class="btn btn-secondary"
                    data-prometheus-vincular="<?php echo $escapar($vincular['acao']); ?>">
                    <?php echo Text::_('COM_PROMETHEUS_CONTATOS_VINCULAR_CONTATO'); ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($displayData['contatos'] === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_SEM_CONTATOS_NA_EMPRESA'); ?></div>
<?php else : ?>
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_PROMETHEUS_CONTATOS_TITULO'); ?></caption>
        <thead>
            <tr class="d-none d-md-table-row">
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_CAMPO_NOME_LABEL'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_COLUNA_CARGO_NA_EMPRESA'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_CAMPO_EMAIL_LABEL'); ?></th>
                <th scope="col"><?php echo Dica::coluna('COM_PROMETHEUS_CONTATOS_COLUNA_SITUACAO'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($displayData['contatos'] as $contato) :
            $anonimizado = $contato['situacao'] === 'anonimizado';
            ?>
            <tr class="d-block d-md-table-row">
                <th scope="row" class="d-block d-md-table-cell">
                    <?php if (!$anonimizado) : ?>
                        <?php echo Referencia::link([
                            'nome'   => $contato['nome'],
                            'opcao'  => 'com_prometheus_contatos',
                            'ficha'  => 'contato',
                            'id'     => $contato['id'],
                            'janela' => true,
                            'pagina' => ($displayData['abrir'])($contato['id']),
                        ]); ?>
                    <?php else : ?>
                        <?php echo $escapar($contato['nome']); ?>
                    <?php endif; ?>
                </th>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold">
                        <?php echo Text::_('COM_PROMETHEUS_CONTATOS_COLUNA_CARGO_NA_EMPRESA'); ?>
                    </span>
                    <?php echo $contato['cargo'] === '' ? $semValor : $escapar($contato['cargo']); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold">
                        <?php echo Text::_('COM_PROMETHEUS_CONTATOS_CAMPO_EMAIL_LABEL'); ?>
                    </span>
                    <?php echo $contato['email'] === '' ? $semValor : $escapar($contato['email']); ?>
                </td>
                <td class="d-block d-md-table-cell">
                    <span class="d-md-none fw-bold">
                        <?php echo Text::_('COM_PROMETHEUS_CONTATOS_COLUNA_SITUACAO'); ?>
                    </span>
                    <?php echo LayoutHelper::render('situacao', ['situacao' => $contato['situacao']], __DIR__); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
