<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * O aceite (RF-DEL-008, RN-02): quem recebeu vira o Líder da prospecção, com a data da resposta. A pendente só se
 * aceita uma vez; cancelada ou respondida antes, o aceite é recusado e o Líder não muda.
 */
final class Aceitar
{
    public function __construct(
        private readonly PortasDaDelegacao $portas,
        private readonly RespostaDaDelegacao $respostas
    ) {
    }

    /**
     * @throws  DelegacaoRecusada | \DomainException  Recusa da delegação ou da troca do Líder (traduzida).
     */
    public function executar(int $id, int $usuarioId): void
    {
        $linha       = DelegacaoDoDesignado::de($this->portas, $id, $usuarioId);
        $prospeccoes = $this->portas->vizinhos->prospeccoes;
        $prospeccao  = ProspeccaoAberta::de($prospeccoes, (int) $linha['prospeccao_id']);

        $transacao = $this->portas->trilha->transacao;
        $transacao->executar(function () use ($linha, $prospeccao, $usuarioId, $prospeccoes): void {
            $this->respostas->gravar($linha, Delegacao::PENDENTE, new Resposta(Delegacao::ACEITA), $usuarioId);
            $prospeccoes->trocarLider($prospeccao['id'], (int) $linha['colaborador_id']);
        });
    }
}
