<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Component\Demandas\Administrator\View\Rotulos;

/**
 * Janela "Questionário" da ficha da prospecção (RF-DEM-014): a última resposta, com a versão, quando e quem, o
 * resultado e as respostas no texto da versão em que foram dadas; na Triagem, "Responder" a quem registra demandas.
 *
 * @var array{resposta: array<string, mixed>|null, prospeccao: int, responde: bool} $displayData
 */
$resposta  = $displayData['resposta'];
$responder = Route::_(
    'index.php?option=com_prometheus_demandas&view=questionario&tmpl=component&prospeccao='
        . (int) $displayData['prospeccao'],
    false
);
$quem      = $resposta === null ? '' : (string) Factory::getContainer()->get(UserFactoryInterface::class)
    ->loadUserById((int) $resposta['quem'])->name;

/**
 * Os pontos que a opção deu, por dimensão ("Aderência: Dentro do perfil 1; Área: ..."); sem pontos gravados na resposta
 * anterior a eles, o texto diz isso, nunca zero.
 *
 * @param   array<string, string>|null  $pontos  Dimensão => "resultado=pontos", separados por vírgula.
 */
$pontosDoItem = static function (?array $pontos): string {
    if ($pontos === null) {
        return Text::_('COM_PROMETHEUS_DEMANDAS_PONTOS_NAO_GRAVADOS');
    }

    $partes = [];

    foreach (Rotulos::DIMENSOES as $dimensao => $dominio) {
        $itens = [];

        foreach (array_filter(explode(',', $pontos[$dimensao] ?? '')) as $par) {
            [$resultado, $valor] = array_pad(explode('=', $par, 2), 2, '0');
            $itens[]             = Rotulos::valor($dominio, $resultado) . ' ' . $valor;
        }

        if ($itens !== []) {
            $partes[] = Text::_(Rotulos::NOMES[$dimensao]) . ': ' . implode(', ', $itens);
        }
    }

    return Text::sprintf('COM_PROMETHEUS_DEMANDAS_PONTOS_DA_OPCAO', $partes === [] ? '—' : implode('; ', $partes));
};

$linhas    = $resposta === null ? [] : [
    'COM_PROMETHEUS_DEMANDAS_DIMENSAO_ADERENCIA' => Rotulos::valor('resultado_aderencia', $resposta['aderencia']),
    'COM_PROMETHEUS_DEMANDAS_AREA_PRINCIPAL'     => Rotulos::valor('area', $resposta['area']),
    'COM_PROMETHEUS_DEMANDAS_AREAS_DE_APOIO'     => implode(', ', array_map(
        fn ($a) => Rotulos::valor('area', (string) $a),
        $resposta['apoio']
    )),
    'COM_PROMETHEUS_DEMANDAS_DIMENSAO_NATUREZA'  => Rotulos::valor('natureza_servico', $resposta['natureza']),
];
?>
<div class="p-3">
    <?php if ($resposta === null) : ?>
        <p><?php echo Text::_('COM_PROMETHEUS_DEMANDAS_SEM_RESPOSTA_DA_PROSPECCAO'); ?></p>
    <?php else : ?>
        <p class="small">
            <?php echo Text::sprintf(
                'COM_PROMETHEUS_DEMANDAS_RESPONDIDO_EM',
                (int) $resposta['versao'],
                HTMLHelper::_('date', $resposta['quando'], Text::_('DATE_FORMAT_LC5')),
                htmlspecialchars($quem, ENT_QUOTES, 'UTF-8')
            ); ?>
        </p>
        <dl class="row">
            <?php foreach ($linhas as $chave => $valor) : ?>
                <dt class="col-sm-4"><?php echo Dica::coluna($chave); ?></dt>
                <dd class="col-sm-8"><?php echo htmlspecialchars($valor ?: '—', ENT_QUOTES, 'UTF-8'); ?></dd>
            <?php endforeach; ?>
        </dl>
        <ol class="mb-3">
            <?php foreach ($resposta['itens'] as $item) :
                $escolha = trim($item['sigla'] . ' ' . $item['opcao']);
                ?>
                <li>
                    <?php echo htmlspecialchars($item['enunciado'], ENT_QUOTES, 'UTF-8'); ?>
                    <br>
                    <strong><?php echo htmlspecialchars($escolha, ENT_QUOTES, 'UTF-8'); ?></strong>
                    <br>
                    <small class="text-muted">
                        <?php echo htmlspecialchars($pontosDoItem($item['pontos']), ENT_QUOTES, 'UTF-8'); ?>
                    </small>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    <?php if ($displayData['responde']) : ?>
        <a class="btn btn-primary" href="<?php echo htmlspecialchars($responder, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo Text::_($resposta === null
                ? 'COM_PROMETHEUS_DEMANDAS_RESPONDER_QUESTIONARIO'
                : 'COM_PROMETHEUS_DEMANDAS_RESPONDER_DE_NOVO'); ?>
        </a>
    <?php endif; ?>
</div>
