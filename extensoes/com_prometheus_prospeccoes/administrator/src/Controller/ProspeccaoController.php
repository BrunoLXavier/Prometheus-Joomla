<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\Joomla\Mvc\ControladorDeFicha;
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
 * × (liberar). As tarefas do quadro (mudar de status, transição fora do quadro e dispensa) estão em TarefasDoQuadro.
 */
class ProspeccaoController extends ControladorDeFicha
{
    use TarefasDoQuadro;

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

        $id      = $this->input->getInt('id');
        $secao   = $this->secaoPedida();
        $dados   = (array) $this->input->post->get('jform', [], 'array');
        $usuario = (int) $this->app->getIdentity()->id;
        $novas   = $this->criaTags($id, $secao, $dados);
        $gravou  = false;

        // Sem o bloqueio, a recusa (mensagem e volta) já foi feita, e nada se criou.
        if ($novas && !$this->retomarPosse($id)) {
            return false;
        }

        try {
            $this->componente()->casos()->transacao()->executar(
                function () use ($key, $urlVar, $id, $secao, $dados, $usuario, $novas, &$gravou): void {
                    $antes  = $this->antesDaSecao($id, $secao);
                    $gravou = $this->gravarSecao($key, $urlVar, $dados, $novas)
                        && $this->depoisDaSecao($id, $secao, ['dados' => $dados, 'apresentacao' => $antes], $usuario);
                }
            );
        } catch (GravacaoDesfeita) {
            return false;
        } catch (ProspeccaoRecusada $e) {
            $this->voltarASecao($id, $dados, $e);

            return false;
        }

        if ($gravou) {
            $this->setRedirect($this->depoisDaJanela($id));
        }

        return $gravou;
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
        return parent::getRedirectToItemAppend($recordId, $urlVar) . '&secao=' . $this->secaoPedida();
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
     * O que a seção grava além dos campos dela, na mesma transação: as pessoas ou as empresas vinculadas; o instante
     * das percepções, no registro da apresentação; a temperatura, depois das respostas.
     *
     * @param   array{dados: array<string, mixed>, apresentacao: ?RegistroDaApresentacao}  $antes  O que veio do
     *          formulário e a apresentação como estava antes da gravação.
     *
     * @return  bool  Sempre true: a recusa vem como exceção.
     *
     * @throws  ProspeccaoRecusada  Pessoa ou empresa que não pode entrar, data futura, prospecção encerrada.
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
            default        => null,
        };

        return true;
    }

    /**
     * A apresentação como estava antes da gravação da seção dela: o caso de uso compara as percepções.
     */
    private function antesDaSecao(int $id, string $secao): ?RegistroDaApresentacao
    {
        return $secao === 'apresentacao' ? $this->componente()->casos()->repositorio()->apresentacao($id) : null;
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
        // A recusa toma o lugar do "salvo" que o save() do núcleo já tinha posto, antes de a transação ser desfeita.
        $this->setRedirect($this->getRedirectUrlToItem($id, 'id'), Text::_(ChavesDosTextos::erro($e->codigo)), 'error');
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
