<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * A decisão da Coordenação, depois da gravação da seção Triagem e na mesma transação (RN-60, RN-39, decisão 3C): a
 * decisão só muda na Triagem; a que encerra ("Fora do perfil" ou "Encaminhar ou coexecutar") leva a prospecção a
 * Não aderente pela transição do quadro (MudarDeStatus: a permissão da transição, os requisitos, o histórico, as
 * dispensas e a temperatura). A recusa da transição desfaz a gravação da seção, pela transação de quem chama.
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
     * @throws  ProspeccaoRecusada  Decisão trocada fora da Triagem, transição negada ou com requisito pendente.
     */
    public function executar(int $id, string $antes, int $usuarioId): bool
    {
        $status  = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        $decisao = $this->portas->prospeccoes->foto($id)->decisao ?? '';

        if ($status !== Etapas::TRIAGEM) {
            return $decisao === $antes ? false
                : throw new ProspeccaoRecusada(ProspeccaoRecusada::DECISAO_FORA_DA_TRIAGEM);
        }

        if (!DecisaoDaCoordenacao::encerra($decisao)) {
            return false;
        }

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
