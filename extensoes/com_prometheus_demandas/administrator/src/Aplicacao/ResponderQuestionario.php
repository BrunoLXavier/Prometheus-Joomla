<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\RespostasDadas;
use Prometheus\Component\Demandas\Administrator\Dominio\ResultadoDoQuestionario;

/**
 * Responde o questionário de qualificação (RF-DEM-009, RF-DEM-013, RN-26, RN-33, RN-60): a revisão calcula o resultado
 * sem gravar; gravar exige todas as respostas na versão em uso, guarda o texto da versão e preenche a qualificação da
 * prospecção, que só se responde na Triagem, numa transação só.
 */
final class ResponderQuestionario
{
    /** O status da Triagem no fluxo das Prospecções, o único em que o questionário se responde (RF-DEM-014). */
    public const TRIAGEM = 'triagem';

    public function __construct(private readonly PortasDaDemanda $portas)
    {
    }

    /**
     * @param   array<int, int>  $escolhas  Posição da pergunta => posição da opção.
     *
     * @return  array{0: RespostasDadas, 1: ResultadoDoQuestionario}  As respostas e o resultado, sem gravar.
     *
     * @throws  DemandaRecusada  Sem versão em uso, versão trocada ou opção inexistente.
     */
    public function revisar(int $versaoId, array $escolhas): array
    {
        $versao = $this->portas->questionario->emUso()
            ?? throw new DemandaRecusada(DemandaRecusada::SEM_VERSAO_EM_USO);

        if ($versao->id !== $versaoId) {
            throw new DemandaRecusada(DemandaRecusada::VERSAO_MUDOU);
        }

        $respostas = new RespostasDadas($versao, $escolhas);
        $regras    = $this->portas->vizinhos->regras;

        return [$respostas, ResultadoDoQuestionario::calcular(
            $respostas->pontos(),
            $regras->ordens(),
            $regras->minimoApoio()
        )];
    }

    /**
     * @param   array<int, int>  $escolhas
     *
     * @throws  DemandaRecusada    Fora da Triagem, resposta faltando ou versão trocada.
     * @throws  \DomainException   A recusa das Prospecções (prospecção aberta por outra pessoa).
     */
    public function executar(int $prospeccaoId, int $versaoId, array $escolhas, int $usuarioId): void
    {
        // O status se confere dentro da transação, junto com a gravação: uma mudança de status entre a conferência e a
        // escrita não passa.
        $gravar = function () use ($prospeccaoId, $versaoId, $escolhas, $usuarioId): void {
            $status = $this->portas->vizinhos->prospeccoes->status($prospeccaoId)
                ?? throw new DemandaRecusada(DemandaRecusada::INEXISTENTE);

            if ($status !== self::TRIAGEM) {
                throw new DemandaRecusada(DemandaRecusada::FORA_DA_TRIAGEM);
            }

            $this->gravar($prospeccaoId, $versaoId, $escolhas, $usuarioId);
        };
        $this->portas->trilha->transacao->executar($gravar);
    }

    /**
     * Grava dentro da transação de quem chama (o registro da demanda).
     *
     * @param   array<int, int>  $escolhas
     */
    public function gravar(int $prospeccaoId, int $versaoId, array $escolhas, int $usuarioId): void
    {
        [$respostas, $resultado] = $this->revisar($versaoId, $escolhas);
        $respostas->exigirTodas();

        $id = $this->portas->questionario->gravarResposta($prospeccaoId, $respostas, $resultado, $usuarioId);
        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria(Contextos::RESPOSTA, $id, AcaoAuditada::CRIACAO, $usuarioId))
                ->comValores([], [
                    'prospeccao_id' => $prospeccaoId,
                    'versao'        => $respostas->versao->numero,
                    'respostas'     => \count($respostas->escolhas()),
                ] + $resultado->paraProspeccao())
        );
        $this->portas->vizinhos->prospeccoes->qualificar(
            $prospeccaoId,
            $resultado->paraProspeccao() + ['trl_inicial' => $respostas->nivelDoTrl()]
        );
    }
}
