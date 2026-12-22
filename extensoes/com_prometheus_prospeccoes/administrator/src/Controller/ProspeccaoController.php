<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Model\ProspeccaoModel;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Edição de uma seção da prospecção (RF-PRO-013), aberta na janela (tmpl=component): o check-out ao abrir (edit), a
 * posse viva ao gravar (PosseDaFicha), a gravação da seção e do que vem com ela (pessoas, empresas, o registro da
 * apresentação, a temperatura) numa transação só, e a volta à ficha ao salvar, ao cancelar ou ao fechar a janela pelo
 * × (liberar). As tarefas do quadro (mudar de status, transição fora do quadro e dispensa) estão em TarefasDoQuadro;
 * as do handoff, em TarefasDoHandoff.
 */
class ProspeccaoController extends ControladorDeFicha
{
    use TarefasDoQuadro;
    use TarefasDoHandoff;
    use SecaoNaFicha;
    use JanelasFinais;
    use LeituraDaFicha;

    protected const string OPCAO = ProspeccoesComponent::OPCAO;

    protected const string LISTA = 'prospeccoes';

    /**
     * Grava a seção; as linhas de Pessoas ou Empresas se gravam na mesma transação. As tags novas do Enquadramento
     * viram valores do domínio só com core.edit e o bloqueio de quem grava, e dentro da transação: se o save() do
     * núcleo recusar (validação, tabela), a criação se desfaz. Uma recusa desfaz tudo e volta à seção com o digitado.
     *
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();

        $id    = $this->input->getInt('id', 0);
        $secao = $this->secaoPedida();
        $dados = (array) $this->input->post->get('jform', [], 'array');

        if ($this->secaoRecusada($id, $secao)) {
            return false;
        }

        $novas  = $this->criaTags($id, $secao, $dados);
        $gravou = false;

        // Sem o bloqueio, a recusa (mensagem e volta) já foi feita, e nada se criou.
        if (($novas || $this->retomaSemEditar($secao)) && !$this->retomarPosse($id)) {
            return false;
        }

        try {
            $this->componente()->casos()->transacao()->executar(
                function () use ($key, $urlVar, $id, $secao, $dados, $novas, &$gravou): void {
                    $antes  = ['dados' => $dados] + $this->antesDaSecao($id, $secao);
                    $gravou = $this->gravarSecao($key, $urlVar, $dados, $novas)
                        && $this->depoisDaSecao($id, $secao, $antes, (int) $this->app->getIdentity()->id);
                }
            );
        } catch (GravacaoDesfeita) {
            return false;
        } catch (ProspeccaoRecusada $e) {
            $this->voltarASecao($id, $dados, $e);

            return false;
        }

        $this->avisarCoordenacao($id, $gravou);

        return $this->fecharDepoisDeGravar($id, $gravou);
    }

    /**
     * @param   string|null  $key  Chave primária.
     *
     * @return  bool
     */
    public function cancel($key = null)
    {
        $id     = $this->input->getInt('id');
        $saiu   = parent::cancel($key);

        $this->setRedirect($this->depoisDaJanela($id));

        return $saiu;
    }

    /**
     * Fechar a janela da seção pelo × devolve a posse de quem a abriu (o data-checkin-url do botão que a abriu), sem
     * resposta: a ficha recarrega em seguida.
     */
    public function liberar(): void
    {
        $this->checkToken();

        $id = $this->input->getInt('id');

        if ($id > 0) {
            $this->attemptCheckin($this->getModel(), $id, 'id');
            $this->releaseEditId($this->option . '.edit.' . $this->context, $id);
        }

        $this->app->close();
    }

    /**
     * @param   int     $recordId  Registro.
     * @param   string  $urlVar    Nome do id na URL.
     *
     * @return  string
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
    {
        $para = $this->secaoPedida() === 'encerramento' ? '&para=' . $this->paraPedido() : '';

        return parent::getRedirectToItemAppend($recordId, $urlVar) . '&secao=' . $this->secaoPedida() . $para;
    }

    /**
     * Se a gravação traz tag nova a criar: no Enquadramento, com core.edit (sem ela, o save() do núcleo recusa e nada
     * se cria).
     *
     * @param   array<string, mixed>  $dados  O que veio do formulário.
     */
    private function criaTags(int $id, string $secao, array $dados): bool
    {
        return $secao === 'enquadramento' && $id > 0 && TagsNovas::temNovas((array) ($dados['tags'] ?? []))
            && $this->allowSave(['id' => $id], 'id');
    }

    /**
     * O save() do núcleo, com as tags novas já criadas; a recusa dele, depois de criadas, desfaz a transação. A seção
     * reabre com o digitado (o texto da tag nova), não com o código que a transação desfeita apaga.
     *
     * @param   array<string, mixed>  $dados  O que veio do formulário.
     *
     * @throws  GravacaoDesfeita  O núcleo recusou depois de as tags novas serem criadas.
     */
    private function gravarSecao(?string $key, ?string $urlVar, array $dados, bool $novas): bool
    {
        if ($novas) {
            $this->input->post->set('jform', ['tags' => TagsNovas::emCodigos((array) $dados['tags'])] + $dados);
        }

        $gravou = parent::save($key, $urlVar);

        if (!$gravou && $novas) {
            $this->input->post->set('jform', $dados);
            $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', $dados);

            throw new GravacaoDesfeita();
        }

        return $gravou;
    }

    private function secaoPedida(): string
    {
        $secao = $this->input->getCmd('secao', '');

        return \in_array($secao, ProspeccaoModel::SECOES, true) ? $secao : ProspeccaoModel::SECOES[0];
    }

    /**
     * @return  string  Na janela de encerramento, o status final a que ela leva (para=).
     */
    private function paraPedido(): string
    {
        return (string) preg_replace('/[^a-z_]/', '', $this->input->getCmd('para', ''));
    }

    /**
     * O que a seção grava além dos campos dela, na mesma transação: as pessoas ou as empresas vinculadas; o instante
     * das percepções, no registro da apresentação; a temperatura, depois das respostas; a decisão da Coordenação; a
     * faixa da estimativa e o aviso do ticket a mandar; as fontes de receita; os parceiros de PD&I; as receitas por
     * ano do contrato; o aceite e o encerramento sem conversão, que mudam para o status final.
     *
     * @param   array{dados: array<string, mixed>, apresentacao: ?RegistroDaApresentacao, decisao: string}  $antes  O
     *          que veio do formulário, a apresentação e a decisão como estavam antes da gravação.
     *
     * @return  bool  Sempre true: a recusa vem como exceção.
     *
     * @throws  ProspeccaoRecusada  Pessoa, empresa ou parceiro que não pode entrar, data futura, prospecção encerrada,
     *                              decisão ou aceite recusados.
     */
    private function depoisDaSecao(int $id, string $secao, array $antes, int $usuario): bool
    {
        $casos = $this->componente()->casos();
        $dados = $antes['dados'];

        match ($secao) {
            'pessoas'      => $casos->gravarLigacoes()->pessoas($id, (array) ($dados['pessoas'] ?? []), $usuario),
            'empresas'     => $casos->gravarLigacoes()->empresas($id, (array) ($dados['empresas'] ?? []), $usuario),
            'apresentacao' => $casos->registrarApresentacao()->executar(
                $id,
                $antes['apresentacao'] ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE),
                $usuario
            ),
            'temperatura'  => $casos->avaliarTemperatura()->depoisDasRespostas($id, $usuario),
            'qualificacao' => $this->componente()->avisarMudanca($id),
            'triagem'      => $this->decidir($id, $antes['decisao']),
            'solucao_tecnica' => $this->depoisDaEstimativa($id),
            'comercial'    => $casos->registrarComercial()
                ->executar($id, $this->linhasFiltradas($dados, 'fontes'), $usuario),
            'proposta'     => $casos->registrarProposta()
                ->executar($id, $this->linhasFiltradas($dados, 'parceiros'), $usuario),
            'contrato'     => $casos->registrarContrato()
                ->executar($id, $this->linhasFiltradas($dados, 'receitas'), $usuario),
            'aceite'       => $this->mudarPelaJanela($id, Etapas::ACEITA),
            'encerramento' => $this->mudarPelaJanela($id, $this->paraPedido()),
            default        => null,
        };

        return true;
    }

    /**
     * A apresentação e a decisão como estavam antes da gravação da seção delas: os casos de uso comparam.
     *
     * @return  array{apresentacao: ?RegistroDaApresentacao, decisao: string}
     */
    private function antesDaSecao(int $id, string $secao): array
    {
        $casos = $this->componente()->casos();

        return [
            'apresentacao' => $secao === 'apresentacao' ? $casos->registrarApresentacao()->antes($id) : null,
            'decisao'      => $secao === 'triagem' ? $casos->decidirAderencia()->antes($id) : '',
        ];
    }

    /**
     * A gravação foi desfeita (inclusive o check-in): a seção volta aberta, com o digitado e o motivo.
     *
     * @param   array<string, mixed>  $dados  O que veio do formulário.
     */
    private function voltarASecao(int $id, array $dados, ProspeccaoRecusada $e): void
    {
        $contexto = $this->option . '.edit.' . $this->context;

        $this->holdEditId($contexto, $id);
        $this->app->setUserState($contexto . '.data', $dados);
        // A recusa vem antes do que já está na fila (os requisitos pendentes da decisão) e toma o lugar do "salvo" que
        // o save() do núcleo já tinha posto, antes de a transação ser desfeita.
        $fila = $this->app instanceof CMSApplication ? $this->app->getMessageQueue(true) : [];
        $this->app->enqueueMessage(Text::sprintf(ChavesDosTextos::erro($e->codigo), $e->quem), 'error');

        foreach ($fila as $mensagem) {
            $this->app->enqueueMessage($mensagem['message'], $mensagem['type']);
        }

        $this->setRedirect($this->getRedirectUrlToItem($id, 'id'), '', 'error');
    }

    /**
     * Na janela, a página que a fecha e recarrega a ficha; fora dela, a própria ficha.
     */
    private function depoisDaJanela(int $id): string
    {
        $janela = $this->input->getCmd('tmpl', '') === 'component' ? '&layout=fechar&tmpl=component' : '';

        return Route::_('index.php?option=' . $this->option . '&view=ficha' . $janela . '&id=' . $id, false);
    }

    private function componente(): ProspeccoesComponent
    {
        /** @var ProspeccoesComponent */
        return $this->app->bootComponent($this->option);
    }
}
