<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\EncerramentoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Encerramento;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * A mudança para um status final pela janela que grava e muda de uma vez (decisão 3A), depois da gravação dos campos
 * da janela e na mesma transação: o aceite leva de Em avaliação para Aceita (RN-77); o encerramento sem conversão, a
 * Recusada, Desistência ou Não aderente pela saída do quadro do status atual (RN-21). Só com a data da decisão até
 * hoje e o valor final não negativo, pela transição do quadro (MudarDeStatus: a permissão da transição, os requisitos
 * conferidos no registro gravado, o histórico, as dispensas e a temperatura). A recusa desfaz a gravação dos campos,
 * pela transação de quem chama. Na transição fora do quadro para um status final sem conversão, os campos do
 * encerramento se gravam aqui (registrar), antes da transição de exceção, na mesma transação.
 */
final class Encerrar
{
    public function __construct(
        private readonly PortasDaProspeccao $portas,
        private readonly MudarDeStatus $mudar,
        private readonly EncerramentoDaProspeccao $encerramento
    ) {
    }

    /**
     * @param   string  $para  Aceita, ou um status final sem conversão que sai do quadro do status atual.
     *
     * @throws  ProspeccaoRecusada  Aceite fora de Em avaliação, saída que não existe no status atual, data da decisão
     *                              futura, valor final negativo, transição negada ou com requisito pendente.
     */
    public function executar(int $id, string $para, int $usuarioId): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
        $aceite = $para === Etapas::ACEITA;

        if ($aceite && $status !== Etapas::EM_AVALIACAO) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::ACEITE_FORA_DA_AVALIACAO);
        }

        if (!$aceite && !Etapas::saidaSemConversao($status, $para)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::SAIDA_INVALIDA);
        }

        $foto  = $this->portas->prospeccoes->foto($id);
        $agora = $this->portas->trilha->relogio->agora();

        if ($aceite) {
            $foto?->aceite?->conferir($agora);
        } else {
            $foto?->encerramento?->conferir($agora);
        }

        $transicao = $this->portas->fluxo->transicaoDoQuadro($status, $para)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_INVALIDA);

        try {
            $this->mudar->executar($id, $transicao, $usuarioId);
        } catch (ProspeccaoRecusada $e) {
            // Quem confere os requisitos já listou o que falta: a recusa diz só que a janela não foi gravada.
            $pendencias = $aceite ? ProspeccaoRecusada::ACEITE_COM_PENDENCIAS
                : ProspeccaoRecusada::ENCERRAMENTO_COM_PENDENCIAS;

            throw $e->codigo === ProspeccaoRecusada::TRANSICAO_RECUSADA ? new ProspeccaoRecusada($pendencias) : $e;
        }
    }

    /**
     * Os campos do encerramento, na transação da transição fora do quadro para um status final sem conversão (a
     * conferência dos requisitos dela lê o que se gravou aqui), com a auditoria dos valores antes e depois.
     *
     * @throws  ProspeccaoRecusada  Prospecção encerrada, causa fora do domínio ou data da decisão futura.
     */
    public function registrar(int $id, Encerramento $encerramento, int $usuarioId): void
    {
        $status = $this->portas->prospeccoes->travar($id)
            ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if (Etapas::final($status)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
        }

        if ($encerramento->temCausa() && !$this->encerramento->causaAtiva($encerramento->causa)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::CAUSA_INATIVA);
        }

        $encerramento->conferir($this->portas->trilha->relogio->agora());

        $antes  = $this->encerramento->gravar($id, $encerramento, $usuarioId);
        $depois = [
            'causa_nao_conversao' => $encerramento->causa === '' ? null : $encerramento->causa,
            'data_decisao'        => $encerramento->dataDecisao === '' ? null : $encerramento->dataDecisao,
            'licoes_aprendidas'   => $encerramento->licoes === '' ? null : $encerramento->licoes,
        ];

        if ($antes !== $depois) {
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores($antes, $depois)
            );
        }
    }
}
