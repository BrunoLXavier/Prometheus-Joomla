<?php

namespace Prometheus\Component\Delegacao\Administrator\Controller;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\PedidoDeDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Extension\CasosDoComponente;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;
use Prometheus\Component\Delegacao\Administrator\Extension\Mensagens;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tarefas da delegação (RF-DEL-001 a 009), da condução e da execução: delegar, registrar a fila esgotada,
 * aceitar, recusar, cancelar, assumir o redirecionamento e a contagem do item do menu. Cada uma confere o token e a
 * permissão; a identidade de quem responde é conferida no caso de uso.
 */
class DelegacaoController extends BaseController
{
    /**
     * Ver DelegacaoComponent::OPCAO.
     *
     * @var string
     */
    protected $option = DelegacaoComponent::OPCAO;

    public function delegar(): bool
    {
        $pedido = $this->pedido($this->input->post->getInt('colaborador', 0))
            ->comMotivoDaTroca($this->input->post->getString('motivo_da_troca', ''));
        // Na recusa, a tela volta com os textos e a linha escolhida (a visão lê e limpa).
        $this->web()->setUserState(DelegacaoComponent::DIGITADO, [
            'justificativa'   => $pedido->justificativa,
            'motivo_da_troca' => $pedido->motivoDaTroca(),
            'colaborador'     => $pedido->colaboradorId,
        ]);

        return $this->executar(
            'prometheus.delegar',
            fn () => $this->casos()->delegar()->executar($pedido, $this->usuario(), $this->tipo()),
            [$this->ficha($pedido->prospeccaoId), $this->tipo() === Delegacao::EXECUCAO
                ? 'COM_PROMETHEUS_DELEGACAO_MSG_DELEGADA_EXECUCAO' : 'COM_PROMETHEUS_DELEGACAO_MSG_DELEGADA'],
            $this->tela('delegar', $pedido->prospeccaoId, $pedido->area)
        ) && $this->esquecer();
    }

    public function esgotada(): bool
    {
        $pedido  = $this->pedido(0);
        $decisao = $this->input->post->getCmd('decisao', '');
        $fechar  = 'index.php?option=com_prometheus_prospeccoes&view=ficha&layout=fechar&tmpl=component&id='
            . $pedido->prospeccaoId;
        // Na recusa (também a do campo vazio, que o botão deixa ir ao servidor), a janela volta com o digitado.
        $this->web()->setUserState(DelegacaoComponent::DIGITADO, [
            'decisao' => $decisao, 'justificativa' => $pedido->justificativa,
        ]);

        return $this->executar(
            'prometheus.delegar',
            fn () => $this->casos()->registrarFilaEsgotada()->executar(
                $pedido,
                $decisao,
                $this->usuario(),
                $this->tipo()
            ),
            [$fechar, 'COM_PROMETHEUS_DELEGACAO_MSG_EXCECAO_REGISTRADA'],
            $this->tela('delegar', $pedido->prospeccaoId, $pedido->area) . '&layout=esgotada&tmpl=component'
        ) && $this->esquecer();
    }

    public function aceitar(): bool
    {
        $id         = $this->id();
        $linha      = $this->casos()->repositorio()->delegacao($id);
        $prospeccao = (int) ($linha['prospeccao_id'] ?? 0);
        $mensagem   = ($linha['tipo'] ?? '') === Delegacao::EXECUCAO
            ? 'COM_PROMETHEUS_DELEGACAO_MSG_ACEITA_EXECUCAO' : 'COM_PROMETHEUS_DELEGACAO_MSG_ACEITA';

        return $this->executar(
            'prometheus.responder',
            fn () => $this->casos()->aceitar()->executar($id, $this->usuario()),
            [$this->ficha($prospeccao), $mensagem],
            'index.php?option=' . $this->option . '&view=responder&id=' . $id
        );
    }

    public function recusar(): bool
    {
        $id = $this->id();

        return $this->executar(
            'prometheus.responder',
            fn () => $this->casos()->recusar()->executar($id, $this->motivo(), $this->usuario()),
            [$this->minhas(), 'COM_PROMETHEUS_DELEGACAO_MSG_RECUSADA'],
            'index.php?option=' . $this->option . '&view=responder&id=' . $id
        );
    }

    public function cancelar(): bool
    {
        $id = $this->id();

        // Quem pode delegar (Coordenação e Administrador) cancela qualquer pendente, não só a que delegou.
        return $this->executar(
            'prometheus.delegar',
            fn () => $this->casos()->cancelar()->executar($id, $this->motivo(), $this->usuario(), true),
            [$this->minhas() . '&aba=delegadas', 'COM_PROMETHEUS_DELEGACAO_MSG_CANCELADA'],
            $this->minhas() . '&aba=delegadas'
        );
    }

    public function assumir(): bool
    {
        $id         = $this->id();
        $prospeccao = (int) ($this->casos()->repositorio()->delegacao($id)['prospeccao_id'] ?? 0);

        return $this->executar(
            'prometheus.responder',
            fn () => $this->casos()->assumir()->executar($id, $this->usuario()),
            [$this->ficha($prospeccao), 'COM_PROMETHEUS_DELEGACAO_MSG_ASSUMIDA'],
            $this->ficha($prospeccao)
        );
    }

    /**
     * index.php?option=com_prometheus_delegacao&task=delegacao.contagem&format=json: quantas delegações aguardam a
     * resposta de quem vê, para o número no item do menu.
     *
     * @throws  \Exception  403 sem core.manage.
     */
    public function contagem(): void
    {
        $this->exigir('core.manage');

        $casos       = $this->casos();
        $colaborador = $casos->vizinhos()->doUsuario($this->usuario());
        // As duas delegações contam: a da condução e a da execução.
        $pendentes   = $colaborador > 0 ? $casos->repositorio()->pendentesPara([$colaborador], false, null) : [];
        $quantas     = $pendentes[$colaborador] ?? 0;

        echo new JsonResponse($quantas);

        $this->app->close();
    }

    /**
     * @param   array{0: string, 1: string}  $sucesso  Para onde ir e a mensagem.
     *
     * @throws  \Exception  403 sem a permissão; o token inválido encerra a requisição.
     */
    private function executar(string $permissao, \Closure $caso, array $sucesso, string $recusa): bool
    {
        $this->checkToken();
        $this->exigir($permissao);

        try {
            $caso();
        } catch (DelegacaoRecusada $e) {
            $this->setRedirect(Route::_($recusa, false), Mensagens::de($e), 'error');

            return false;
        } catch (\DomainException $e) {
            $this->setRedirect(Route::_($recusa, false), $e->getMessage(), 'error');

            return false;
        }

        $this->setRedirect(Route::_($sucesso[0], false), Text::_($sucesso[1]));

        return true;
    }

    /**
     * @throws  \Exception  403 sem a permissão no componente.
     */
    private function exigir(string $permissao): void
    {
        if (!$this->app->getIdentity()->authorise($permissao, $this->option)) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function pedido(int $colaborador): PedidoDeDelegacao
    {
        return new PedidoDeDelegacao(
            $this->input->post->getInt('prospeccao', 0),
            $this->input->post->getCmd('area', ''),
            $colaborador,
            $this->input->post->getString('justificativa', '')
        );
    }

    /**
     * A delegação da tarefa: o id do formulário, ou a linha marcada na lista (cid[]).
     */
    private function id(): int
    {
        $marcadas = array_map('intval', (array) $this->input->post->get('cid', [], 'array'));

        return $this->input->post->getInt('id', 0) ?: (int) ($marcadas[0] ?? 0);
    }

    /**
     * O tipo da delegação do formulário; o que não é um tipo conhecido vale como a condução.
     */
    private function tipo(): string
    {
        $tipo = $this->input->post->getCmd('tipo', '');

        return \in_array($tipo, Delegacao::TIPOS, true) ? $tipo : Delegacao::CONDUCAO;
    }

    private function motivo(): string
    {
        return $this->input->post->getString('motivo', '');
    }

    private function usuario(): int
    {
        return (int) $this->app->getIdentity()->id;
    }

    private function ficha(int $prospeccao): string
    {
        return 'index.php?option=com_prometheus_prospeccoes&view=ficha&id=' . $prospeccao;
    }

    private function minhas(): string
    {
        return 'index.php?option=' . $this->option . '&view=minhas';
    }

    private function tela(string $visao, int $prospeccao, string $area): string
    {
        return 'index.php?option=' . $this->option . '&view=' . $visao . '&prospeccao=' . $prospeccao
            . ($area !== '' ? '&area=' . $area : '')
            . ($this->tipo() === Delegacao::EXECUCAO ? '&tipo=' . Delegacao::EXECUCAO : '');
    }

    private function esquecer(): bool
    {
        $this->web()->setUserState(DelegacaoComponent::DIGITADO, null);

        return true;
    }

    private function web(): CMSWebApplicationInterface
    {
        return $this->app instanceof CMSWebApplicationInterface ? $this->app
            : throw new \LogicException(self::class . ': só na aplicação web');
    }

    private function casos(): CasosDoComponente
    {
        $componente = $this->app->bootComponent($this->option);

        return $componente instanceof DelegacaoComponent ? $componente->casos()
            : throw new \LogicException(self::class . ': sem o componente');
    }
}
