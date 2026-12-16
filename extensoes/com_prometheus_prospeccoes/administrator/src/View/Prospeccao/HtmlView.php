<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Biblioteca\Joomla\Mvc\FichaSoLeitura;
use Prometheus\Component\Prospeccoes\Administrator\Extension\AvaliacaoNaTela;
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
    public Form $form;

    public \stdClass $item;

    /** A seção que se edita. */
    public string $secao = '';

    /** Se outra pessoa edita a prospecção agora. */
    public bool $soLeitura = false;

    /** Na apresentação, quando as percepções foram gravadas e a marca de atraso, em HTML; vazio nas outras seções. */
    public string $percepcoesGravadas = '';

    /** Se a prospecção está encerrada: só as Observações se editam (RN-72). */
    public bool $encerrada = false;

    /** Na Triagem, para quem registra a decisão: o aviso e o botão de quando ela encerra a prospecção (3C). */
    public bool $decisaoQueEncerra = false;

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

        $this->avisarDecisao($form);
        $this->acompanharObrigacaoDaVisita($form);
        $this->calcularValor($form);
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
     * Só para leitura, sem Salvar: se outra pessoa tem a posse viva ou se a prospecção encerrada não edita a seção.
     */
    private function travarSeNaoEdita(Form $form): void
    {
        $dono            = (int) ($this->item->checked_out ?? 0);
        $id              = (int) ($this->item->id ?? 0);
        $this->encerrada = (bool) ($this->componente()->prospeccao($id)['encerrada'] ?? false);
        $this->soLeitura = ($dono > 0 && $dono !== (int) $this->getCurrentUser()->id)
            || !$this->componente()->secaoEditavel($id, $this->secao);

        if ($this->soLeitura) {
            FichaSoLeitura::travar($form);
        }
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

        $base = Fontes::moedaBase();

        if ($base === null || $this->soLeitura) {
            return;
        }

        [$decimal, $milhar] = NumeroNoIdioma::separadores();
        $documento = $this->getDocument();
        $documento->addScriptOptions('prometheus.valor', [
            'base'      => $base->codigoIso,
            'simbolo'   => DinheiroNaTela::simbolo($base),
            'casas'     => $base->casas,
            'decimal'   => $decimal,
            'milhar'    => $milhar,
            'aCalcular' => Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_A_CALCULAR'),
        ]);
        $ativos = $documento->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile(ProspeccoesComponent::OPCAO);
        $ativos->useScript('com_prometheus_prospeccoes.estimativa');
    }

    private function componente(): ProspeccoesComponent
    {
        /** @var ProspeccoesComponent */
        return Factory::getApplication()->bootComponent(ProspeccoesComponent::OPCAO);
    }
}
