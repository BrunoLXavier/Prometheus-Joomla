<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O aceite (etapa 6, RN-77, decisão 3A), depois da gravação dos campos da janela do aceite e na mesma transação: só
 * em Em avaliação, com a data da decisão até hoje e o valor final não negativo, a prospecção muda para Aceita pela
 * transição do quadro (MudarDeStatus: a permissão da transição, os requisitos conferidos no registro gravado, o
 * histórico, as dispensas e a temperatura). A recusa desfaz a gravação dos campos, pela transação de quem chama.
 */
final class Aceitar
{
    public function __construct(private readonly PortasDaProspeccao $portas, private readonly MudarDeStatus $mudar)
    {
    }

    /**
     * @throws  ProspeccaoRecusada  Fora de Em avaliação, data da decisão futura, valor final negativo, transição negada
     *                              ou com requisito pendente.
     */
    public function executar(int $id, int $usuarioId): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if ($status !== Etapas::EM_AVALIACAO) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::ACEITE_FORA_DA_AVALIACAO);
        }

        $this->portas->prospeccoes->foto($id)?->aceite?->conferir($this->portas->trilha->relogio->agora());

        $transicao = $this->portas->fluxo->transicaoDoQuadro(Etapas::EM_AVALIACAO, Etapas::ACEITA)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_INVALIDA);

        try {
            $this->mudar->executar($id, $transicao, $usuarioId);
        } catch (ProspeccaoRecusada $e) {
            // Quem confere os requisitos já listou o que falta: a recusa diz só que o aceite não foi gravado.
            throw $e->codigo === ProspeccaoRecusada::TRANSICAO_RECUSADA
                ? new ProspeccaoRecusada(ProspeccaoRecusada::ACEITE_COM_PENDENCIAS) : $e;
        }
    }
}
