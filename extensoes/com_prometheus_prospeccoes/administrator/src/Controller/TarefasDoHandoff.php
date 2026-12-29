<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Joomla\Mvc\MensagemDaRecusa;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tarefas da janela Handoff (RN-40), cada uma com o token e a permissão: prometheus.handoff e, para quem a tem só
 * como Líder Responsável, ser o Líder da prospecção (ProspeccoesComponent::podeHandoff). Marcar grava a data e a
 * observação; desmarcar inativa a marca, com o motivo do diálogo. A escrita pega e devolve o bloqueio da prospecção.
 * Feito ou recusado, a janela volta à lista do checklist; a recusa do Marcar volta com o digitado.
 */
trait TarefasDoHandoff
{
    public function marcarHandoff(): void
    {
        $this->checkToken();

        $id    = $this->input->getInt('id', 0);
        $dados = (array) $this->input->post->get('jform', [], 'array');
        $item  = (string) preg_replace('/[^a-z0-9_]/', '', (string) ($dados['handoff_item'] ?? ''));
        $data  = trim((string) ($dados['handoff_data'] ?? ''));
        $marca = ['data' => $data, 'observacao' => (string) ($dados['handoff_observacao'] ?? '')];
        $this->exigirHandoff($id);

        // No formato da tela (DataField); a que não vale volta com a mensagem do campo, e a vazia também (o botão não
        // usa a validação do navegador), com o rótulo para o "→ Ir".
        $rotulo = Text::_('COM_PROMETHEUS_PROSPECCOES_CAMPO_HANDOFF_DATA_LABEL');
        $feito  = $data !== '' && $this->naProspeccao($id, fn (ProspeccoesComponent $c, int $usuario) => $c->casos()
            ->marcarItemDoHandoff()
            ->executar($id, $item, ['data' => DataNaTela::paraBancoOuRecusa($data, $rotulo)] + $marca, $usuario));

        if ($data === '') {
            $this->app->enqueueMessage(MensagemDaRecusa::campoVazio($rotulo), 'error');
        }

        $this->guardarDigitado('handoff.' . $id, ['handoff_item' => $item, 'handoff_data' => $marca['data'],
            'handoff_observacao' => $marca['observacao']], $feito);
        $this->voltarAoHandoff($id, $feito ? '' : $item, 'COM_PROMETHEUS_PROSPECCOES_HANDOFF_MARCADO', $feito);
    }

    public function desmarcarHandoff(): void
    {
        $this->checkToken();

        $id    = $this->input->getInt('id', 0);
        $item  = (string) preg_replace('/[^a-z0-9_]/', '', $this->input->getCmd('item', ''));
        $feito = false;
        $this->exigirHandoff($id);

        try {
            $motivo = new Motivo($this->input->post->getString('motivo', ''));
            $feito  = $this->naProspeccao($id, fn (ProspeccoesComponent $c, int $usuario) => $c->casos()
                ->desmarcarItemDoHandoff()->executar($id, $item, $motivo, $usuario));
        } catch (MotivoVazio $e) {
            Idioma::carregar();
            $this->app->enqueueMessage(MensagemDaRecusa::de($e), 'error');
        }

        $this->voltarAoHandoff($id, '', 'COM_PROMETHEUS_PROSPECCOES_HANDOFF_DESMARCADO', $feito);
    }

    /**
     * @throws  NotAllowed  Sem a ação, ou Líder Responsável de outra prospecção.
     */
    private function exigirHandoff(int $id): void
    {
        /** @var ProspeccoesComponent $componente */
        $componente = $this->app->bootComponent($this->option);

        if (!$componente->podeHandoff($id)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    /**
     * @param   string  $marcar  O item cujo formulário reabre (a recusa do Marcar); '' para a lista.
     */
    private function voltarAoHandoff(int $id, string $marcar, string $mensagem, bool $feito): void
    {
        if ($feito) {
            $this->app->enqueueMessage(Text::_($mensagem));
        }

        $this->setRedirect(Route::_(
            'index.php?option=' . $this->option . '&view=ficha&layout=handoff&tmpl=component&id=' . $id
            . ($marcar === '' ? '' : '&marcar=' . $marcar),
            false
        ));
    }
}
