<?php

namespace Prometheus\Component\Demandas\Administrator\View\Questionario;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Responder o questionário (RF-DEM-009, 011, 012) e revisar as respostas (RF-DEM-013), na janela: a versão em uso, as
 * escolhas já feitas (guardadas na sessão) e, na revisão, o resultado calculado sem gravar e o Líder.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * A versão em uso (Questionario), ou null sem versão publicada.
     */
    public ?object $versao = null;

    /**
     * @var array<int, int>
     */
    public array $escolhas = [];

    public int $prospeccao = 0;

    /**
     * As perguntas como campos de opção do Joomla (escolhas[p<posição>]), com as escolhas já feitas.
     */
    public ?Form $form = null;

    /**
     * @var array{erro: string, faltam: list<int>, itens: array<int, array{enunciado: string, opcao: string,
     *            sigla: string, papel: string, pontos: array<string, string>}>, resultado: array<string, mixed>}
     */
    public array $revisao = ['erro' => '', 'faltam' => [], 'itens' => [], 'resultado' => []];

    /**
     * @var array{nome: string, area: string}|null
     */
    public ?array $lider = null;

    /**
     * @param   string|null  $tpl  Sublayout.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        $app              = Factory::getApplication();
        $this->prospeccao = $app->getInput()->getInt('prospeccao', 0);
        /** @var DemandasComponent $componente */
        $componente     = $app->bootComponent(DemandasComponent::OPCAO);
        $tela           = $componente->naTela();
        $chave          = DemandasComponent::OPCAO . '.questionario.'
            . ($this->prospeccao > 0 ? $this->prospeccao : 'registro');
        $guardadas      = $app instanceof CMSWebApplicationInterface ? (array) $app->getUserState($chave, []) : [];
        $this->versao   = $tela->emUso();
        $this->escolhas = array_map('intval', (array) ($guardadas['escolhas'] ?? []));

        if ($this->versao !== null && $this->getLayout() !== 'revisao') {
            $this->form = $this->formulario();
        }

        if ($this->versao !== null && $this->getLayout() === 'revisao') {
            // Sem nenhuma resposta guardada (a revisão aberta direto), não há versão a comparar: a revisão diz o que
            // falta, não que a versão mudou.
            $versao        = $this->escolhas === [] ? $this->versao->id : (int) ($guardadas['versao'] ?? 0);
            $this->revisao = $tela->revisar($versao, $this->escolhas);
            $this->lider   = $tela->lider($this->prospeccao, (int) $app->getIdentity()->id);
        }

        Text::script('COM_PROMETHEUS_DEMANDAS_PROGRESSO');
        Text::script('COM_PROMETHEUS_DEMANDAS_FALTAM');
        $this->getDocument()->getWebAssetManager()->useScript('com_prometheus_demandas.questionario');

        parent::display($tpl);
    }

    /**
     * Uma pergunta por campo de opção; enunciado, ajuda e opções são texto do Administrador, por isso entram escapados.
     */
    private function formulario(): Form
    {
        $xml    = new \SimpleXMLElement('<form><fields name="escolhas"><fieldset name="perguntas"/></fields></form>');
        $grupo  = $xml->fields->fieldset;
        $dados  = [];

        foreach ($this->versao->perguntas as $i => $pergunta) {
            $campo = $grupo->addChild('field');
            $campo->addAttribute('name', 'p' . $i);
            $campo->addAttribute('type', 'radio');
            $campo->addAttribute('layout', 'joomla.form.field.radiobasic');
            $campo->addAttribute('label', ($i + 1) . '. ' . $this->escape($pergunta->enunciado));
            $campo->addAttribute('description', $this->escape($pergunta->ajuda));

            foreach ($pergunta->opcoes as $j => $opcao) {
                $selo = $opcao->sigla === '' ? '' : '<span class="badge bg-secondary">' . $this->escape($opcao->sigla)
                    . '</span> ';
                $item = $campo->addChild('option');
                $item->addAttribute('value', (string) $j);
                $item[0] = $selo . $this->escape($opcao->texto) . Dica::comResumo($opcao->texto, $opcao->ajuda);
            }

            if (isset($this->escolhas[$i])) {
                $dados['p' . $i] = (string) $this->escolhas[$i];
            }
        }

        $form = new Form(DemandasComponent::OPCAO . '.questionario');
        $form->load($xml);
        $form->bind(['escolhas' => $dados]);

        return $form;
    }

    /**
     * O destino da janela, nos links e no formulário: a prospecção ou o registro da demanda.
     */
    public function destino(): string
    {
        return ($this->prospeccao > 0 ? '&prospeccao=' . $this->prospeccao : '&registro=1') . '&tmpl=component';
    }
}
