<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * A decisão da Coordenação, depois da gravação da seção Triagem e na mesma transação (RN-60, RN-39, decisão 3C): a
 * decisão só muda na Triagem; a que encerra ("Fora do perfil" ou "Encaminhar ou coexecutar") leva a prospecção a
 * Não aderente pela transição do quadro (MudarDeStatus: a permissão da transição, os requisitos, o histórico, as
 * dispensas e a temperatura), com a causa principal, a data da decisão e as lições gravadas na mesma seção (RN-21,
 * PEN-215). A recusa da transição desfaz a gravação da seção, pela transação de quem chama.
 */
final class DecidirAderencia
{
    public function __construct(private readonly PortasDaProspeccao $portas, private readonly MudarDeStatus $mudar)
    {
    }

    /**
     * @return  string  A decisão como está gravada, para o controlador guardar antes da gravação da seção.
     */
    public function antes(int $id): string
    {
        return $this->portas->prospeccoes->foto($id)->decisao ?? '';
    }

    /**
     * @param   string  $antes  A decisão como estava antes da gravação da seção.
     *
     * @return  bool  Se a decisão encerrou a prospecção.
     *
     * @throws  ProspeccaoRecusada  Decisão trocada fora da Triagem, data da decisão futura, transição negada ou com
     *                              requisito pendente.
     */
    public function executar(int $id, string $antes, int $usuarioId): bool
    {
        $status  = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        $foto    = $this->portas->prospeccoes->foto($id);
        $decisao = $foto->decisao ?? '';

        if ($status !== Etapas::TRIAGEM) {
            return $decisao === $antes ? false
                : throw new ProspeccaoRecusada(ProspeccaoRecusada::DECISAO_FORA_DA_TRIAGEM);
        }

        if (!DecisaoDaCoordenacao::encerra($decisao)) {
            return false;
        }

        // A causa principal, a data e as lições vêm na mesma gravação da seção (RN-21, PEN-215).
        $foto?->encerramento?->conferir($this->portas->trilha->relogio->agora());

        $para      = DecisaoDaCoordenacao::STATUS_DO_ENCERRAMENTO;
        $transicao = $this->portas->fluxo->transicaoDoQuadro(Etapas::TRIAGEM, $para)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_INVALIDA);

        try {
            $this->mudar->executar($id, $transicao, $usuarioId);
        } catch (ProspeccaoRecusada $e) {
            // Quem confere os requisitos já listou o que falta: a recusa diz só que a decisão não foi gravada.
            throw $e->codigo === ProspeccaoRecusada::TRANSICAO_RECUSADA
                ? new ProspeccaoRecusada(ProspeccaoRecusada::DECISAO_COM_PENDENCIAS) : $e;
        }

        return true;
    }
}
