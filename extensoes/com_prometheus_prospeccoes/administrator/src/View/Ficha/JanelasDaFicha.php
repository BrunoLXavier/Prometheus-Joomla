<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Ficha;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Prometheus\Biblioteca\Joomla\Mvc\NaoEncontrado;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\View\DadosDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\View\DadosDoFechamento;
use Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao\SugestoesDaJanela;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As páginas que a ficha abre na janela (tmpl=component, RI-09): os dados seção por seção, as empresas, a avaliação
 * de temperatura, o Valor e a trilha simplificada, a etapa já feita, o que outro componente devolve (o Histórico da
 * Auditoria), a dispensa de um requisito, a transição fora do quadro, o encerramento sem conversão já registrado, o
 * checklist de handoff (JanelaDoHandoff) e a página de "feito", que fecha a janela.
 */
trait JanelasDaFicha
{
    /** @var array<string, list<array{0: string, 1: string}>>  Seção => [rótulo, valor] dos dados para leitura. */
    public array $dados = [];

    /** @var list<string>  As seções que a janela mostra. */
    public array $secoes = [];

    /** A etapa já feita que a janela mostra. */
    public string $etapa = '';

    /** O formulário da dispensa ou da transição fora do quadro. */
    public ?Form $form = null;

    /** @var array<string, mixed>  O requisito que se dispensa, como o quadro o lista. */
    public array $requisito = [];

    /**
     * Se quem vê abre as janelas do aceite e do encerramento: "Encerrar a prospecção" e a transição no componente
     * (decisão 10D); a de cada saída se confere no botão (podeTransicao()) e de novo no servidor.
     */
    public bool $encerra = false;

    /** O título da janela do componente vizinho, já traduzido. */
    public string $tituloDaAba = '';

    /** O HTML que o componente vizinho devolveu, já escapado por ele. */
    public string $htmlDaAba = '';

    private function prepararJanela(): void
    {
        $entrada = Factory::getApplication()->getInput();

        match ($this->getLayout()) {
            'fechar'    => $this->fechar(),
            'dados'     => $this->comDados(array_keys(DadosDaProspeccao::de($this->item, $this->prospeccao))),
            'etapa'     => $this->etapaFeita($entrada->getCmd('etapa', '')),
            'aba'       => $this->abaVizinha($entrada->getCmd('aba', '')),
            'dispensar' => $this->dispensa($entrada->getInt('requisito', 0)),
            'excecao'   => $this->foraDoQuadro(),
            'encerramento' => $this->encerramento(),
            'handoff'   => $this->janelaDoHandoff(),
            'empresas', 'temperatura', 'valor', 'trilha' => null,
            default     => throw NaoEncontrado::excecao(),
        };
    }

    /**
     * A consulta dos dados aberta como página (a referência a esta prospecção, sem a janela, M8): o título com a
     * identificação e o Voltar, como as leituras das outras fichas (VisaoDeLeitura).
     */
    private function titularALeituraComoPagina(): void
    {
        $emJanela = Factory::getApplication()->getInput()->getCmd('tmpl', '') === 'component';

        if ($this->getLayout() !== 'dados' || $emJanela) {
            return;
        }

        ToolbarHelper::title(
            Text::sprintf('COM_PROMETHEUS_PROSPECCOES_CONSULTA_DE', $this->escape($this->prospeccao['identificacao'])),
            'eye'
        );
        ToolbarHelper::back();
    }

    /**
     * A página que fecha a janela: as mensagens voltam à sessão depois que a página as mostrou (onAfterRender), para a
     * ficha recarregada mostrá-las de novo.
     */
    private function fechar(): void
    {
        $app = Factory::getApplication();

        if ($app instanceof CMSApplication) {
            $app->getDispatcher()->addListener('onAfterRender', function () use ($app): void {
                $app->getSession()->set('application.queue', $app->getMessageQueue(true));
            });
        }

        $ativos = $this->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile(ProspeccoesComponent::OPCAO);
        $ativos->useScript('com_prometheus_prospeccoes.fechar');
    }

    /**
     * @param   list<string>  $secoes  As seções a mostrar.
     */
    private function comDados(array $secoes): void
    {
        $this->dados  = DadosDaProspeccao::de($this->item, $this->prospeccao);
        $this->secoes = $secoes;

        if (\in_array('qualificacao', $secoes, true)) {
            array_unshift($this->dados['qualificacao'], $this->respostaDoQuestionario());
        }
    }

    /**
     * A versão do questionário e quem respondeu (RF-DEM-014), como as Demandas a dão pela aba delas, já escapada.
     *
     * @return  array{0: string, 1: string}
     */
    private function respostaDoQuestionario(): array
    {
        $codigo = 'questionario_respondido';

        foreach ($this->abasDasOutrasExtensoes((int) $this->item->id) as $aba) {
            if (isset($aba->feitos[$codigo])) {
                return ['COM_PROMETHEUS_PROSPECCOES_CAMPO_QUESTIONARIO_LABEL', $aba->feitos[$codigo]];
            }
        }

        return [
            'COM_PROMETHEUS_PROSPECCOES_CAMPO_QUESTIONARIO_LABEL',
            Text::_('COM_PROMETHEUS_PROSPECCOES_QUESTIONARIO_NAO_RESPONDIDO'),
        ];
    }

    /**
     * @throws  \RuntimeException  Etapa que a prospecção ainda não deixou (404).
     */
    private function etapaFeita(string $etapa): void
    {
        $ordem = array_keys(DadosDaProspeccao::SECOES_DA_ETAPA);
        $atual = array_search($this->prospeccao['etapa'], $ordem, true);
        $esta  = array_search($etapa, $ordem, true);

        if ($esta === false || ($atual !== false && $esta >= $atual)) {
            throw NaoEncontrado::excecao();
        }

        $this->etapa = $etapa;
        $this->comDados(DadosDaProspeccao::SECOES_DA_ETAPA[$etapa]);
    }

    /**
     * @throws  \RuntimeException  Nenhum componente devolveu essa janela para quem vê (404).
     */
    private function abaVizinha(string $chave): void
    {
        foreach ($this->abasDasOutrasExtensoes($this->prospeccao['id']) as $aba) {
            if ($aba->chave === $chave) {
                $this->tituloDaAba = Text::_($aba->titulo);
                $this->htmlDaAba   = $aba->html;

                return;
            }
        }

        throw NaoEncontrado::excecao();
    }

    /**
     * @throws  \RuntimeException  Requisito que não está pendente no quadro atual (404).
     */
    private function dispensa(int $requisito): void
    {
        $quadro = $this->componente()->quadro($this->prospeccao['id'], $this->prospeccao['status']);

        foreach ($quadro['itens'] as $item) {
            if ((int) $item['requisito'] === $requisito && !$item['cumprido'] && !$item['dispensado']) {
                $this->requisito = $item + ['proximo' => Rotulos::status((string) $quadro['proximo'])];
                $this->form      = $this->formulario('dispensa');
                $this->form->bind($this->digitado('dispensar.' . $this->prospeccao['id'] . '.' . $requisito));
                $this->form->setValue('requisito', null, $requisito);

                return;
            }
        }

        throw NaoEncontrado::excecao();
    }

    /**
     * @throws  NotAllowed  Sem a ação da Coordenação.
     */
    private function foraDoQuadro(): void
    {
        if (!$this->excecao) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->form = $this->formulario('excecao');
        $digitado   = $this->digitado('excecao.' . $this->prospeccao['id']);
        $this->form->bind($digitado);

        // Hoje só na janela nova: a data apagada que o servidor recusou volta vazia, como foi enviada.
        if ($digitado === [] && (string) $this->form->getValue('data_decisao') === '') {
            $this->form->setValue('data_decisao', null, SugestoesDaJanela::hoje());
        }

        $campo      = $this->form->getField('para');

        if (!$campo instanceof ListField) {
            return;
        }

        foreach ($this->componente()->destinosDaExcecao($this->prospeccao['status']) as $status) {
            $campo->addOption(Rotulos::status($status), ['value' => $status]);
        }
    }

    /**
     * O encerramento sem conversão já registrado, só para leitura (mockup): o status, a causa, a data, as lições e
     * quem mudou o status, e quando.
     *
     * @throws  \RuntimeException  Prospecção que não está num status final sem conversão (404).
     */
    private function encerramento(): void
    {
        if (!\in_array($this->prospeccao['status'], ProspeccoesComponent::SEM_CONVERSAO, true)) {
            throw NaoEncontrado::excecao();
        }

        $this->dados  = ['encerramento' => DadosDoFechamento::semConversao(
            $this->item,
            $this->prospeccao['status'],
            $this->datas['entradaPor'],
            $this->datas['entrada']
        )];
        $this->secoes = ['encerramento'];
        $this->setLayout('dados');
    }

    /**
     * @return  array<string, string>  O que se digitou na recusa anterior desta janela; a leitura o limpa.
     */
    private function digitado(string $chave): array
    {
        $app = Factory::getApplication();

        if (!$app instanceof CMSApplication) {
            return [];
        }

        $chave = ProspeccoesComponent::OPCAO . '.digitado.' . $chave;
        $dados = (array) $app->getUserState($chave, []);
        $app->setUserState($chave, null);

        return $dados;
    }

    private function formulario(string $nome): Form
    {
        $form = Factory::getContainer()->get(FormFactoryInterface::class)
            ->createForm(ProspeccoesComponent::OPCAO . '.' . $nome, ['control' => 'jform']);
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/' . ProspeccoesComponent::OPCAO . "/forms/$nome.xml");

        return $form;
    }
}
