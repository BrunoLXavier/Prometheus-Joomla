<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View\Ficha;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Biblioteca\Joomla\Mvc\NaoEncontrado;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\View\Prospeccao\SugestoesDaJanela;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A janela Handoff da Aceita (mockup "Janela: Handoff", RN-40): os itens ativos do domínio item_handoff, menos o do
 * responsável, com "Feito em", "Por" e Marcar ou Desmarcar para quem marca; o Marcar abre, abaixo da lista, a data
 * (hoje, editável) e a observação. Na recusa, o que se digitou volta.
 */
trait JanelaDoHandoff
{
    /** @var list<array{codigo: string, rotulo: string, data: string, por: string, observacao: string}> */
    public array $itensDoHandoff = [];

    /** O item cujo Marcar está aberto; '' sem. */
    public string $marcar = '';

    /**
     * Se a prospecção está Aceita: o quadro da passagem à execução toma o lugar do encerramento (decisão 5C).
     */
    public function naAceita(): bool
    {
        // A Aceita é o único status final com conversão.
        return $this->encerrada() && !\in_array($this->prospeccao['status'], ProspeccoesComponent::SEM_CONVERSAO, true);
    }

    /**
     * Na Aceita, o botão Handoff na barra (mockup "Ficha: Aceita"): quem marca, marca na janela; os outros só a veem.
     */
    private function botaoDoHandoff(Toolbar $barra): void
    {
        if (!$this->naAceita()) {
            return;
        }

        $barra->popupButton('handoff', 'COM_PROMETHEUS_PROSPECCOES_HANDOFF')
            ->popupType('iframe')
            ->url(Route::_($this->pagina('handoff') . '&tmpl=component', false))
            ->textHeader(Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_JANELA_HANDOFF',
                $this->prospeccao['identificacao']
            ))
            ->icon('icon-tasks')
            ->buttonClass('btn btn-secondary')
            ->attributes(['data-close-on-message' => '', 'data-reload-on-close' => '']);
    }

    /**
     * @throws  \RuntimeException  Prospecção que não está Aceita (404).
     */
    private function janelaDoHandoff(): void
    {
        if (!$this->naAceita()) {
            throw NaoEncontrado::excecao();
        }

        $id                   = $this->prospeccao['id'];
        $this->itensDoHandoff = $this->componente()->aceitaNaTela()->itensDaJanela($id);
        $pendentes            = array_column(
            array_filter($this->itensDoHandoff, fn (array $i) => $i['data'] === ''),
            'codigo'
        );
        $marcar               = Factory::getApplication()->getInput()->getCmd('marcar', '');

        if (!$this->podeHandoff) {
            return;
        }

        $ativos = $this->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile(ProspeccoesComponent::OPCAO);
        // O handoff.js depende do lib_prometheus.motivo, que vem do registro da biblioteca.
        $ativos->getRegistry()->addExtensionRegistryFile('lib_prometheus');
        $ativos->useScript('com_prometheus_prospeccoes.handoff');

        if (\in_array($marcar, $pendentes, true)) {
            $this->marcar = $marcar;
            $this->form   = $this->formulario('prospeccao');
            $this->form->bind($this->digitado('handoff.' . $id) + ['handoff_data' => SugestoesDaJanela::hoje()]);
            $this->form->setValue('handoff_item', null, $marcar);
        }
    }
}
