<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * Assumir a condução sugerida (RF-DEL-009, RN-34): o primeiro colaborador da fila de condução da área sugerida, com a
 * carga abaixo do limite, vira o Líder e vai para o fim da fila; quem chega depois é recusado sem mudar nada.
 */
final class AssumirRedirecionamento
{
    public function __construct(
        private readonly PortasDaDelegacao $portas,
        private readonly FilaDaArea $filas,
        private readonly RespostaDaDelegacao $respostas
    ) {
    }

    /**
     * @throws  DelegacaoRecusada | \DomainException  Recusa da sugestão, da fila ou da troca do Líder (traduzida).
     */
    public function executar(int $id, int $usuarioId): void
    {
        $sugestao = $this->portas->delegacoes->delegacao($id);

        if ($sugestao === null || $sugestao['origem'] !== Delegacao::REDIRECIONADA) {
            throw new DelegacaoRecusada(DelegacaoRecusada::INEXISTENTE);
        }

        $vizinhos   = $this->portas->vizinhos;
        $prospeccao = $vizinhos->prospeccoes->prospeccao((int) $sugestao['prospeccao_id']);
        $area       = (string) $sugestao['area'];

        if (
            $sugestao['situacao'] !== Delegacao::SUGERIDA || $prospeccao === null || $prospeccao['encerrada']
            || $prospeccao['area'] !== $area
        ) {
            throw new DelegacaoRecusada(DelegacaoRecusada::SUGESTAO_ENCERRADA);
        }

        $colaborador = $this->quemAssume($area, $usuarioId, $prospeccao['liderId']);

        $this->portas->trilha->transacao->executar(
            function () use ($sugestao, $colaborador, $area, $usuarioId, $prospeccao): void {
                $resposta = new Resposta(Delegacao::ACEITA, null, $colaborador);
                $this->respostas->gravar($sugestao, Delegacao::SUGERIDA, $resposta, $usuarioId);
                $this->portas->vizinhos->colaboradores->designar($colaborador, $area);
                $this->portas->vizinhos->prospeccoes->trocarLider($prospeccao['id'], $colaborador);
            }
        );
    }

    /**
     * @return  int  O colaborador de quem assume: da fila da área, que não é o Líder e com a carga abaixo do limite.
     *
     * @throws  DelegacaoRecusada  NAO_APTO, JA_E_LIDER ou CARGA_CHEIA.
     */
    private function quemAssume(string $area, int $usuarioId, int $liderId): int
    {
        $colaborador = $this->portas->vizinhos->colaboradores->doUsuario($usuarioId);
        $fila        = $this->filas->de($area);
        $candidato   = $colaborador > 0 ? $fila->candidato($colaborador) : null;

        if ($candidato === null) {
            throw new DelegacaoRecusada(DelegacaoRecusada::NAO_APTO);
        }

        if ($colaborador === $liderId) {
            throw new DelegacaoRecusada(DelegacaoRecusada::JA_E_LIDER);
        }

        if ($candidato->cheio($fila->limite)) {
            throw new DelegacaoRecusada(DelegacaoRecusada::CARGA_CHEIA);
        }

        return $colaborador;
    }
}
