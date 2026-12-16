<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AceitaNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

/**
 * O cabeçalho curto da ficha (RF-PRO-007): empresa, status, Líder, área, temperatura (que abre a avaliação), Valor e
 * trilha simplificada (que abrem a conta e os critérios); na saída sem conversão, a causa e a data da decisão, com a
 * janela do encerramento; na Aceita, o responsável pela execução e o Handoff; e as janelas dos dados, das empresas,
 * do que outros componentes devolvem (o Histórico) e, para a Coordenação, a transição fora do quadro.
 *
 * @var \Prometheus\Component\Prospeccoes\Administrator\View\Ficha\HtmlView $this
 */
$p        = $this->prospeccao;
$semValor = Text::_('COM_PROMETHEUS_PROSPECCOES_SEM_VALOR');
$empresa  = Rotulos::empresa($p['empresaId']) ?? [];
// "Razão social (SIGLA) · UF": a razão social abre a leitura da empresa; a sigla e a UF vêm do cadastro.
$sigla    = (string) ($empresa['sigla'] ?? '');
$uf       = Rotulos::valor('uf', (string) ($empresa['uf'] ?? ''));
$siglaEUf = ($sigla === '' ? '' : ' (' . $sigla . ')') . ($uf === '' ? '' : ' · ' . $uf);
$campos   = [
    'COM_PROMETHEUS_PROSPECCOES_CAMPO_EMPRESA_LABEL'     => Referencia::link([
        'nome'   => Rotulos::nomeDaEmpresa($p['empresaId']) ?: $semValor,
        'opcao'  => 'com_prometheus_empresas',
        'ficha'  => 'empresa',
        'id'     => $p['empresaId'],
        'janela' => true,
    ]) . $this->escape($siglaEUf),
    'COM_PROMETHEUS_PROSPECCOES_COLUNA_STATUS'            => '<span class="badge bg-info">'
        . $this->escape(Rotulos::status($p['status'])) . '</span>',
    'COM_PROMETHEUS_PROSPECCOES_CAMPO_LIDER_LABEL'       => Referencia::link([
        'nome'   => Rotulos::colaborador($p['liderId']) ?: $semValor,
        'opcao'  => 'com_prometheus_colaboradores',
        'ficha'  => 'colaborador',
        'id'     => $p['liderId'],
        'janela' => true,
    ]),
    'COM_PROMETHEUS_PROSPECCOES_CAMPO_AREA_LABEL'        => $this->escape(
        Rotulos::valor('area', $p['area']) ?: $semValor
    ),
    // A temperatura abre a avaliação (D-28), mesmo vazia: é lá que se responde às questões.
    'COM_PROMETHEUS_PROSPECCOES_CAMPO_TEMPERATURA_LABEL' => '<button type="button" '
        . 'class="btn btn-link p-0 align-baseline" ' . $this->janela(
            $this->pagina('temperatura'),
            Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_TEMPERATURA', $p['identificacao'])
        ) . '>' . $this->escape(Rotulos::valor('temperatura', $p['temperatura']) ?: $semValor) . '</button>',
];

// Na saída sem conversão, a causa e a data da decisão (RN-21); "Encerramento" abre o registro completo.
$semConversao = \in_array($p['status'], ProspeccoesComponent::SEM_CONVERSAO, true);

if ($semConversao) {
    $campos['COM_PROMETHEUS_PROSPECCOES_CAMPO_CAUSA_LABEL'] = $this->escape(
        Rotulos::valor('motivo_nao_conversao', (string) ($this->item->causa_nao_conversao ?? ''))
            ?: Text::_('COM_PROMETHEUS_PROSPECCOES_CAUSA_NAO_REGISTRADA')
    );
    $decisao = (string) ($this->item->data_decisao ?? '');
    $campos['COM_PROMETHEUS_PROSPECCOES_DECIDIDA_EM'] = $decisao === '' ? $this->escape($semValor)
        : HTMLHelper::_('date', $decisao, Text::_('DATE_FORMAT_LC4'), null);
}

// Na Aceita, o responsável pela execução, quando a delegação dela foi aceita (RN-35); enquanto pendente, quem a recebeu
// e "Aguarda o aceite", que vêm escapados da Delegação (AbaDaFicha).
$execucao = (int) ($this->item->responsavel_execucao_id ?? 0);
$pendente = AceitaNaTela::RESPONSAVEL_PENDENTE;
$aguarda  = $this->naAceita() ? ($this->abaDoFeito($pendente)?->feitos[$pendente] ?? '') : '';

if ($aguarda !== '') {
    $campos['COM_PROMETHEUS_PROSPECCOES_CAMPO_RESPONSAVEL_EXECUCAO_LABEL'] = $aguarda;
} elseif ($this->naAceita() && $execucao > 0) {
    $campos['COM_PROMETHEUS_PROSPECCOES_CAMPO_RESPONSAVEL_EXECUCAO_LABEL'] = Referencia::link([
        'nome'   => Rotulos::colaborador($execucao) ?: $semValor,
        'opcao'  => 'com_prometheus_colaboradores',
        'ficha'  => 'colaborador',
        'id'     => $execucao,
        'janela' => true,
    ]);
}

// O Valor (RN-76) abre a origem e a conta; a trilha (RN-67), os critérios. Os dois se calculam na leitura.
if ($this->solucao !== null) {
    $valor  = $this->solucao['valor'] ?: Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_A_CALCULAR');
    $trilha = $this->solucao['trilha']
        ? '<span class="badge bg-success">' . Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_SIMPLIFICADA') . '</span>'
        : '<span class="badge bg-secondary">' . Text::_('COM_PROMETHEUS_PROSPECCOES_TRILHA_COMPLETA') . '</span>';
    $campos['COM_PROMETHEUS_PROSPECCOES_CAMPO_VALOR_LABEL'] = '<button type="button" '
        . 'class="btn btn-link p-0 align-baseline" ' . $this->janela(
            $this->pagina('valor'),
            Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_VALOR', $p['identificacao'])
        ) . '>' . $this->escape($valor) . '</button>';
    $campos['COM_PROMETHEUS_PROSPECCOES_COLUNA_TRILHA'] = '<button type="button" '
        . 'class="btn btn-link p-0 align-baseline" ' . $this->janela(
            $this->pagina('trilha'),
            Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_TRILHA', $p['identificacao'])
        ) . '>' . $trilha . '</button>';
}

$titulo   = $p['identificacao'];
$empresas = 1 + \count((array) $this->item->empresas);
// Botão => [atributos da janela, rótulo já traduzido e escapado, classe].
$acoes    = [
    [
        $this->janela($this->pagina('dados'), Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_DADOS', $titulo)),
        Text::_('COM_PROMETHEUS_PROSPECCOES_DADOS'),
        'btn-secondary',
    ],
    [
        $this->janela($this->pagina('empresas'), Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_EMPRESAS', $titulo)),
        Text::sprintf('COM_PROMETHEUS_PROSPECCOES_EMPRESAS_N', $empresas),
        'btn-secondary',
    ],
];

if ($semConversao) {
    array_unshift($acoes, [
        $this->janela(
            $this->pagina('encerramento'),
            Text::sprintf('COM_PROMETHEUS_PROSPECCOES_JANELA_ENCERRAMENTO', $titulo)
        ),
        Text::_('COM_PROMETHEUS_PROSPECCOES_SECAO_ENCERRAMENTO'),
        'btn-secondary',
    ]);
}

// A aba sem conteúdo só oferece ações e feitos ao quadro (a delegação da execução pendente): não vira botão.
foreach (array_filter($this->abas, fn ($aba) => $aba->html !== '') as $aba) {
    $acoes[] = [
        $this->janela($this->pagina('aba', '&aba=' . $aba->chave), Text::_($aba->titulo) . ' · ' . $titulo),
        $this->escape(Text::_($aba->titulo)),
        'btn-secondary',
    ];
}

if ($this->excecao) {
    $acoes[] = [
        $this->janela($this->pagina('excecao'), Text::_('COM_PROMETHEUS_PROSPECCOES_FORA_DO_QUADRO')),
        Text::_('COM_PROMETHEUS_PROSPECCOES_FORA_DO_QUADRO'),
        'btn-outline-secondary',
    ];
}
?>
<section class="card mb-3">
    <div class="card-body">
        <dl class="row mb-2">
            <?php foreach ($campos as $chave => $valor) : ?>
                <dt class="col-12 col-md-3"><?php echo Text::_($chave) . Dica::html($chave); ?></dt>
                <dd class="col-12 col-md-9"><?php echo $valor; ?></dd>
            <?php endforeach; ?>
        </dl>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($acoes as [$atributos, $rotulo, $classe]) : ?>
                <button type="button" class="btn <?php echo $classe; ?>" <?php echo $atributos; ?>>
                    <?php echo $rotulo; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>
