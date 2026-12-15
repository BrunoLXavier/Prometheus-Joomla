<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Joomla\Mvc\MensagemDaRecusa;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tarefas do quadro da etapa, cada uma com o token e a permissão dela: mudar de status pela transição do quadro
 * (core.execute.transition, RN-71 a 73), a transição fora do quadro (prometheus.transicao_excecao, só a Coordenação,
 * com motivo, RF-PRO-012) e a dispensa de um requisito (o grupo de dispensa dele, que as Regras conferem, RN-71). A
 * escrita na prospecção pega e devolve o bloqueio dela (ProspeccoesComponent::comPosse).
 */
trait TarefasDoQuadro
{
    public function mudarStatus(): void
    {
        $this->checkToken();

        $id        = $this->input->getInt('id', 0);
        $transicao = $this->input->getInt('transicao', 0);
        // A permissão do componente e a da transição, que o Administrador ajusta no com_workflow (M19).
        $this->exigirAcao('core.execute.transition');
        $this->exigirAcao('core.execute.transition', $this->option . '.transition.' . $transicao);

        $feito = $this->naProspeccao($id, fn (ProspeccoesComponent $c, int $usuario) => $c->casos()->mudarDeStatus()
            ->executar($id, $transicao, $usuario));

        if ($feito) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_PROSPECCOES_STATUS_MUDOU'));
        }

        // Da janela de confirmação (status final), a página que a fecha leva a mensagem à ficha.
        $janela = $this->input->getCmd('tmpl', '') === 'component' ? '&tmpl=component&layout=fechar' : '';
        $this->setRedirect(
            Route::_('index.php?option=' . $this->option . '&view=ficha' . $janela . '&id=' . $id, false)
        );
    }

    public function foraDoQuadro(): void
    {
        $this->checkToken();
        $this->exigirAcao('prometheus.transicao_excecao');

        $id    = $this->input->getInt('id');
        $dados = (array) $this->input->post->get('jform', [], 'array');
        $para  = (string) preg_replace('/[^a-z_]/', '', (string) ($dados['para'] ?? ''));
        $feito = false;

        try {
            $motivo = new Motivo((string) ($dados['motivo'] ?? ''));
            $feito  = $this->naProspeccao($id, fn (ProspeccoesComponent $c, int $usuario) => $c->casos()
                ->transicaoForaDoQuadro()->executar($id, $para, $motivo, $usuario));
        } catch (MotivoVazio $e) {
            Idioma::carregar();
            $this->app->enqueueMessage(MensagemDaRecusa::de($e), 'error');
        }

        $digitado = (string) ($dados['motivo'] ?? '');
        $this->guardarDigitado('excecao.' . $id, ['para' => $para, 'motivo' => $digitado], $feito);
        $this->voltarDoQuadro($id, $feito, 'excecao', 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_FEITA');
    }

    public function dispensar(): void
    {
        $this->checkToken();

        $id        = $this->input->getInt('id');
        $dados     = (array) $this->input->post->get('jform', [], 'array');
        $requisito = (int) ($dados['requisito'] ?? 0);
        $regras    = $this->app->bootComponent('com_prometheus_regras');
        $feito     = false;

        try {
            if (!$regras instanceof RegrasService) {
                throw new \DomainException(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_SEM_REGRAS'));
            }

            $this->exigirPendenciaDoQuadro($id, $requisito);
            $regras->dispensar($requisito, ProspeccoesComponent::CONTEXTO, $id, (string) ($dados['motivo'] ?? ''));
            $feito = true;
        } catch (\DomainException $e) {
            $this->app->enqueueMessage($e->getMessage(), 'error');
        }

        $this->guardarDigitado(
            'dispensar.' . $id . '.' . $requisito,
            ['motivo' => (string) ($dados['motivo'] ?? '')],
            $feito
        );
        $this->voltarDoQuadro(
            $id,
            $feito,
            'dispensar&requisito=' . $requisito,
            'COM_PROMETHEUS_PROSPECCOES_DISPENSA_FEITA'
        );
    }

    /**
     * A recusa devolve a janela com o que se digitou (o motivo): fica no estado do usuário até a janela ser aberta de
     * novo, que o lê e o limpa (JanelasDaFicha); gravado com sucesso, não fica nada.
     *
     * @param   array<string, string>  $valores  Campo => valor digitado.
     */
    private function guardarDigitado(string $chave, array $valores, bool $feito): void
    {
        $this->app->setUserState(ProspeccoesComponent::OPCAO . '.digitado.' . $chave, $feito ? null : $valores);
    }

    /**
     * @param   string  $ativo  Onde se confere; sem ele, no componente.
     *
     * @throws  NotAllowed  Sem a ação.
     */
    private function exigirAcao(string $acao, string $ativo = ''): void
    {
        if (!$this->app->getIdentity()->authorise($acao, $ativo === '' ? $this->option : $ativo)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    /**
     * Só se dispensa o que está pendente no quadro da etapa atual da prospecção (nem cumprido, nem já dispensado); na
     * prospecção encerrada, nada (RN-72).
     *
     * @throws  \DomainException  Prospecção que não existe ou encerrada, ou requisito fora do quadro dela.
     */
    private function exigirPendenciaDoQuadro(int $id, int $requisito): void
    {
        /** @var ProspeccoesComponent $componente */
        $componente = $this->app->bootComponent($this->option);
        $prospeccao = $componente->prospeccao($id)
            ?? throw new \DomainException(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_INEXISTENTE'));

        if ($prospeccao['encerrada']) {
            throw new \DomainException(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_JA_ENCERRADA'));
        }

        foreach ($componente->quadro($id, (string) $prospeccao['status'])['itens'] as $item) {
            if ((int) $item['requisito'] === $requisito && !$item['cumprido'] && !$item['dispensado']) {
                return;
            }
        }

        throw new \DomainException(Text::_('COM_PROMETHEUS_PROSPECCOES_ERRO_FORA_DO_QUADRO'));
    }

    /**
     * Executa com o bloqueio da prospecção; a recusa (traduzida pelo serviço) vai para a área de mensagens.
     *
     * @param   \Closure(ProspeccoesComponent, int): void  $acao  O caso de uso.
     */
    private function naProspeccao(int $id, \Closure $acao): bool
    {
        /** @var ProspeccoesComponent $componente */
        $componente = $this->app->bootComponent($this->option);
        $usuario    = (int) $this->app->getIdentity()->id;

        try {
            $componente->comPosse($id, fn () => $acao($componente, $usuario));

            return true;
        } catch (\DomainException $e) {
            $this->app->enqueueMessage($e->getMessage(), 'error');

            return false;
        }
    }

    /**
     * Feito, a janela fecha e a ficha recarrega com a mensagem; recusado, a janela volta ao formulário com o motivo.
     */
    private function voltarDoQuadro(int $id, bool $feito, string $layout, string $mensagem): void
    {
        if ($feito) {
            $this->app->enqueueMessage(Text::_($mensagem));
        }

        $this->setRedirect(Route::_(
            'index.php?option=' . $this->option . '&view=ficha&tmpl=component&id=' . $id . '&layout='
            . ($feito ? 'fechar' : $layout),
            false
        ));
    }
}
