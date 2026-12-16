<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\FichaSoLeitura;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AvaliacaoNaTela;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Model\ProspeccaoModel;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A edição de uma seção da prospecção (layout secao, na janela da ficha): só os campos da seção, com o bloqueio que a
 * tarefa prospeccao.edit pegou; Salvar e Cancelar voltam à ficha pela página que fecha a janela. Se outra pessoa
 * tem a posse viva (o check-out da tarefa não a tomou), a seção abre só para leitura, sem Salvar, com a faixa do
 * plg_system_prometheusbloqueio dizendo quem edita e desde quando. Na prospecção encerrada, só as Observações se
 * editam (RN-72): as outras seções abrem só para leitura, mesmo pela URL digitada.
 */
class HtmlView extends BaseHtmlView
{
    use ContasDaJanela;

    public Form $form;

    public \stdClass $item;

    /** A seção que se edita. */
    public string $secao = '';

    /** Se outra pessoa edita a prospecção agora. */
    public bool $soLeitura = false;

    /** Na apresentação, quando as percepções foram gravadas e a marca de atraso, em HTML; vazio nas outras seções. */
    public string $percepcoesGravadas = '';

    /**
     * Na prospecção encerrada, a chave do aviso do que se edita (RN-72): só as Observações; na Aceita, também o
     * contrato (sem aviso nas duas seções que ela edita). Vazia fora do status final.
     */
    public string $avisoDoFinal = '';

    /** Na Triagem, para quem registra a decisão: o aviso e o botão de quando ela encerra a prospecção (3C). */
    public bool $decisaoQueEncerra = false;

    /** No encerramento, o status final sem conversão de destino (para=) e o nome dele; vazios nas outras seções. */
    public string $para = '';

    public string $nomeDoPara = '';

    /** Na Solução técnica, o ticket médio de referência no formato da tela, para o aviso (RN-11); '' sem ele. */
    public string $ticket = '';

    /** Se a faixa máxima gravada passa do ticket: o aviso abre visível (o script o acompanha ao digitar). */
    public bool $acimaDoTicket = false;

    /**
     * @param   string|null  $tpl  Sublayout.
     */
    public function display($tpl = null): void
    {
        /** @var ProspeccaoModel $model */
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $form = $model->getForm();

        if (!$form instanceof Form) {
            throw new \RuntimeException('', 500);
        }

        $this->form  = $form;
        $this->item  = $model->getItem();
        $this->secao = $model->secao();
        $this->travarSeNaoEdita($form);

        if ($this->secao === 'pessoas') {
            $form->setValue('lider_nome', null, Rotulos::colaborador((int) ($this->item->lider_id ?? 0)));
        }

        $this->ajudasDaSecao($form);
        $this->percepcoesGravadas = $this->secao === 'apresentacao'
            ? AvaliacaoNaTela::percepcoesGravadas($this->item) : '';
        $this->setLayout('secao');
        $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

        // O contato novo, criado pelo Novo do campo de relação, já vem ligado à empresa da prospecção.
        if ($this->secao === 'pessoas' && (int) ($this->item->empresa_id ?? 0) > 0) {
            $this->getDocument()->addScriptOptions(
                'prometheus.relacao.novo',
                ['contato' => ['empresa' => (int) $this->item->empresa_id]]
            );
        }

        parent::display($tpl);
    }

    /**
     * O que cada seção mostra além dos campos: avisos, contas ao digitar e valores sugeridos.
     */
    private function ajudasDaSecao(Form $form): void
    {
        $this->avisarDecisao($form);
        $this->acompanharObrigacaoDaVisita($form);
        $this->calcularValor($form);
        $this->somarAoDigitar();
        $this->destinoDoEncerramento();

        if (!$this->soLeitura) {
            $valor = $this->secao === 'aceite'
                ? $this->componente()->solucaoNaTela()->doId((int) ($this->item->id ?? 0)) : null;
            SugestoesDaJanela::aplicar($form, $this->secao, $valor);
        }
    }

    /**
     * Só para leitura, sem Salvar: se outra pessoa tem a posse viva ou se a prospecção encerrada não edita a seção.
     */
    private function travarSeNaoEdita(Form $form): void
    {
        $dono            = (int) ($this->item->checked_out ?? 0);
        $id              = (int) ($this->item->id ?? 0);
        $this->avisoDoFinal = $this->avisoDoFinal($id);
        $this->soLeitura = ($dono > 0 && $dono !== (int) $this->getCurrentUser()->id)
            || !$this->componente()->secaoEditavel($id, $this->secao);

        if ($this->soLeitura) {
            FichaSoLeitura::travar($form);
        }
    }

    private function avisoDoFinal(int $id): string
    {
        $prospeccao = $this->componente()->prospeccao($id);

        if (!($prospeccao['encerrada'] ?? false)) {
            return '';
        }

        $recusa = $this->componente()->recusaDaSecao($id, $this->secao);
        $aceita = !\in_array($prospeccao['status'], ProspeccoesComponent::SEM_CONVERSAO, true);

        return match (true) {
            $recusa !== '' => ChavesDosTextos::erro($recusa),
            $aceita        => '',
            default        => 'COM_PROMETHEUS_PROSPECCOES_ERRO_SO_OBSERVACOES',
        };
    }

    /**
     * Na Triagem, a decisão que encerra mostra o aviso e troca o texto do Salvar (o script do componente), enquanto o
     * campo se edita.
     */
    private function avisarDecisao(Form $form): void
    {
        $this->decisaoQueEncerra = $this->secao === 'triagem' && !$this->soLeitura
            && $form->getField('decisao_aderencia') !== false
            && $form->getFieldAttribute('decisao_aderencia', 'readonly') !== 'true';

        if ($this->decisaoQueEncerra) {
            $ativos = $this->getDocument()->getWebAssetManager();
            $ativos->getRegistry()->addExtensionRegistryFile(ProspeccoesComponent::OPCAO);
            $ativos->useScript('com_prometheus_prospeccoes.triagem');
        }
    }

    /**
     * Na apresentação editável, o script que liga a obrigação da visita ao formato (o showon esconde os campos no
     * on-line); na trilha simplificada, que os dispensa (RN-67), os dois deixam de ser obrigatórios.
     */
    private function acompanharObrigacaoDaVisita(Form $form): void
    {
        if ($this->secao !== 'apresentacao' || $this->soLeitura) {
            return;
        }

        if ($this->componente()->visitaDispensadaPelaTrilha((int) ($this->item->id ?? 0))) {
            $form->setFieldAttribute('data_visita', 'required', 'false');
            $form->setFieldAttribute('ambientes_visitados', 'required', 'false');
        } else {
            $ativos = $this->getDocument()->getWebAssetManager();
            $ativos->getRegistry()->addExtensionRegistryFile(ProspeccoesComponent::OPCAO);
            $ativos->useScript('com_prometheus_prospeccoes.apresentacao');
        }
    }

    /**
     * Na Solução técnica, o Valor da prospecção como está gravado, só para leitura, e o script que o recalcula ao
     * digitar a faixa (ajuda da tela; quem calcula é o domínio, na leitura).
     */
    private function calcularValor(Form $form): void
    {
        if ($this->secao !== 'solucao_tecnica') {
            return;
        }

        $tela  = $this->componente()->solucaoNaTela()->doId((int) ($this->item->id ?? 0));
        $valor = $tela === null || $tela['valor'] === '' ? Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_A_CALCULAR')
            : $tela['valor'];
        $form->setValue('valor_calculado', null, $valor);

        $ticket       = $this->componente()->solucaoNaTela()->ticket();
        $base         = Fontes::moedaBase();
        $this->ticket = $ticket === '' || $base === null ? '' : DinheiroNaTela::formatar($ticket, $base);
        $this->acimaDoTicket = $this->componente()->solucaoNaTela()->acimaDoTicket((int) $this->item->id) !== null;
        $opcoes       = $this->opcoesDaConta();

        if ($opcoes === null) {
            return;
        }

        $this->getDocument()->addScriptOptions('prometheus.valor', $opcoes + [
            'ticket'    => $ticket,
            'aCalcular' => Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_A_CALCULAR'),
        ]);
        $this->usarScript('com_prometheus_prospeccoes.estimativa');
    }

    /**
     * No encerramento, o status de destino (para=), que o Salvar diz e a ação repete.
     */
    private function destinoDoEncerramento(): void
    {
        if ($this->secao !== 'encerramento') {
            return;
        }

        // A mesma limpeza do controlador, que repete o destino na ação (ProspeccaoController::paraPedido()).
        $para             = Factory::getApplication()->getInput()->getCmd('para', '');
        $this->para       = (string) preg_replace('/[^a-z_]/', '', $para);
        $this->nomeDoPara = Rotulos::status($this->para);
    }

    private function usarScript(string $nome): void
    {
        $ativos = $this->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile(ProspeccoesComponent::OPCAO);
        $ativos->useScript($nome);
    }

    private function componente(): ProspeccoesComponent
    {
        /** @var ProspeccoesComponent */
        return Factory::getApplication()->bootComponent(ProspeccoesComponent::OPCAO);
    }
}
