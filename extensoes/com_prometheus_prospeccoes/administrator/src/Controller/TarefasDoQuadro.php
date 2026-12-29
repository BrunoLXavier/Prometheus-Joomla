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
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Encerramento;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Extension\PermissaoDoEncerrar;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tarefas do quadro da etapa, cada uma com o token e a permissão dela: mudar de status pela transição do quadro
 * (core.execute.transition, RN-71 a 73; para status final, também prometheus.encerrar, decisão 10D), a transição
 * fora do quadro (prometheus.transicao_excecao, só a Coordenação, com motivo e, para um status final sem conversão,
 * a causa, RF-PRO-012, RN-21) e a dispensa de um requisito (o grupo de dispensa dele, que as Regras conferem,
 * RN-71). A escrita na prospecção pega e devolve o bloqueio dela
 * (ProspeccoesComponent::comPosse).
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
        $this->exigirEncerrarNaSaidaFinal($transicao);

        $feito = $this->naProspeccao($id, fn (ProspeccoesComponent $c, int $usuario) => $c->casos()->mudarDeStatus()
            ->executar($id, $transicao, $usuario));

        if ($feito) {
            $this->app->enqueueMessage(Text::_('COM_PROMETHEUS_PROSPECCOES_STATUS_MUDOU'));
        }

        $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=ficha&id=' . $id, false));
    }

    public function foraDoQuadro(): void
    {
        $this->checkToken();
        $this->exigirAcao('prometheus.transicao_excecao');

        $id    = $this->input->getInt('id');
        $dados = (array) $this->input->post->get('jform', [], 'array');
        $para  = (string) preg_replace('/[^a-z_]/', '', (string) ($dados['para'] ?? ''));
        $feito = false;

        $digitado = [];

        foreach (['motivo', 'causa_nao_conversao', 'data_decisao', 'licoes_aprendidas'] as $campo) {
            $digitado[$campo] = trim((string) ($dados[$campo] ?? ''));
        }

        $faltas = self::faltasNaExcecao($para, $digitado);

        foreach ($faltas as $falta) {
            $this->app->enqueueMessage($falta, 'error');
        }

        try {
            $motivo = new Motivo($digitado['motivo']);
            $feito  = $faltas === [] && $this->mudarForaDoQuadro($id, $para, $motivo, $digitado);
        } catch (MotivoVazio $e) {
            Idioma::carregar();
            $this->app->enqueueMessage(MensagemDaRecusa::de($e), 'error');
        }

        $this->guardarDigitado('excecao.' . $id, ['para' => $para] + $digitado, $feito);
        $this->voltarDoQuadro($id, $feito, 'excecao', 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_FEITA');
    }

    /**
     * @param   array<string, string>  $digitado  Os campos da janela.
     */
    private function mudarForaDoQuadro(int $id, string $para, Motivo $motivo, array $digitado): bool
    {
        $mudar = function (ProspeccoesComponent $c, int $usuario) use ($id, $para, $motivo, $digitado): void {
            // Para um status final sem conversão, a causa e a data vão antes, na mesma transação (RN-21).
            if (\in_array($para, ProspeccoesComponent::SEM_CONVERSAO, true)) {
                $c->casos()->encerrar()->registrar($id, self::encerramento($digitado), $usuario);
            }

            $c->casos()->transicaoForaDoQuadro()->executar($id, $para, $motivo, $usuario);
        };

        return $this->naProspeccao($id, function (ProspeccoesComponent $c, int $usuario) use ($mudar): void {
            $c->casos()->transacao()->executar(function () use ($mudar, $c, $usuario): void {
                $mudar($c, $usuario);
            });
        });
    }

    /**
     * Os obrigatórios vazios da janela, cada um com o rótulo que a tela mostra (a lista de erros põe o "→ Ir" no
     * campo): o novo status sempre; a causa e a data, para um status final sem conversão (RN-21). O botão não usa a
     * validação do navegador, para o motivo vazio voltar do servidor; por isso o servidor confere os outros também.
     *
     * @param   array<string, string>  $digitado  Os campos da janela.
     *
     * @return  list<string>
     */
    private static function faltasNaExcecao(string $para, array $digitado): array
    {
        $rotulos = ['para' => 'COM_PROMETHEUS_PROSPECCOES_CAMPO_NOVO_STATUS_LABEL'];

        if (\in_array($para, ProspeccoesComponent::SEM_CONVERSAO, true)) {
            $rotulos += [
                'causa_nao_conversao' => 'COM_PROMETHEUS_PROSPECCOES_CAMPO_CAUSA_LABEL',
                'data_decisao'        => 'COM_PROMETHEUS_PROSPECCOES_CAMPO_DATA_DECISAO_LABEL',
            ];
        }

        $valores = ['para' => $para] + $digitado;
        $faltas  = [];

        foreach ($rotulos as $campo => $rotulo) {
            if (($valores[$campo] ?? '') === '') {
                $faltas[] = MensagemDaRecusa::campoVazio(Text::_($rotulo));
            }
        }

        return $faltas;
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
     * O encerramento digitado na transição fora do quadro, com a data pelo formato da tela, como na seção do
     * encerramento (DataField).
     *
     * @param   array<string, string>  $digitado  Os campos da janela.
     *
     * @throws  \DomainException  A data digitada não existe ou está fora do formato.
     */
    private static function encerramento(array $digitado): Encerramento
    {
        $rotulo = Text::_('COM_PROMETHEUS_PROSPECCOES_CAMPO_DATA_DECISAO_LABEL');

        return new Encerramento([
            'causa'       => $digitado['causa_nao_conversao'],
            'dataDecisao' => DataNaTela::paraBancoOuRecusa($digitado['data_decisao'], $rotulo),
            'licoes'      => $digitado['licoes_aprendidas'],
        ]);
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
     * A saída para status final (Aceita, Recusada, Desistência, Não aderente) é de quem tem "Encerrar a prospecção"
     * (decisão 10D), também pelo POST forjado desta tarefa, que o quadro não usa para elas (abrem as janelas).
     *
     * @throws  NotAllowed  Sem a ação.
     */
    private function exigirEncerrarNaSaidaFinal(int $transicao): void
    {
        /** @var ProspeccoesComponent $componente */
        $componente = $this->app->bootComponent($this->option);
        $para       = $componente->casos()->fluxo()->transicao($transicao)->para ?? '';

        if (Etapas::final($para)) {
            $this->exigirAcao(PermissaoDoEncerrar::ACAO);
        }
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
