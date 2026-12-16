<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FluxoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RepositorioDeProspeccoes;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * As portas de que os casos de uso da prospecção precisam, juntas (objeto nomeado no lugar de muitos parâmetros).
 */
final class PortasDaProspeccao
{
    public function __construct(
        public readonly RepositorioDeProspeccoes $prospeccoes,
        public readonly FluxoDaProspeccao $fluxo,
        public readonly VizinhosDaProspeccao $vizinhos,
        public readonly TrilhaDaProspeccao $trilha
    ) {
    }

    /**
     * Trava a prospecção e confere que está Aceita (RN-72): o contrato, o responsável pela execução e o handoff só
     * se gravam nela. Dentro da transação de quem grava.
     *
     * @throws  ProspeccaoRecusada  Inexistente ou fora da Aceita.
     */
    public function travarAceita(int $id): void
    {
        $status = $this->prospeccoes->travar($id) ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

        if ($status !== Etapas::ACEITA) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::SO_NA_ACEITA);
        }
    }
}
