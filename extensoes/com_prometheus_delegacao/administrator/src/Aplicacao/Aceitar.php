<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * O aceite (RF-DEL-007, RF-DEL-008, RN-02): na condução, quem recebeu vira o Líder da prospecção; na execução, o
 * responsável pela execução, com a data do aceite (C31) e, na troca do responsável, o motivo da delegação, que vai
 * para a trilha da prospecção (RN-35, decisão 4C), gravados pelas Prospecções na mesma transação, que ainda
 * exigem a Aceita e a passagem completa (RN-30). A pendente só se aceita uma vez; cancelada ou respondida antes, o
 * aceite é recusado e a prospecção não muda.
 */
final class Aceitar
{
    public function __construct(
        private readonly PortasDaDelegacao $portas,
        private readonly RespostaDaDelegacao $respostas,
        private readonly Relogio $relogio
    ) {
    }

    /**
     * @throws  DelegacaoRecusada | \DomainException  Recusa da delegação ou das Prospecções (traduzida).
     */
    public function executar(int $id, int $usuarioId): void
    {
        $linha       = DelegacaoDoDesignado::de($this->portas, $id, $usuarioId);
        $prospeccoes = $this->portas->vizinhos->prospeccoes;
        $tipo        = (string) ($linha['tipo'] ?? Delegacao::CONDUCAO);
        $prospeccao  = ProspeccaoAberta::doTipo($prospeccoes, (int) $linha['prospeccao_id'], $tipo);
        $designado   = (int) $linha['colaborador_id'];

        $this->portas->trilha->transacao->executar(
            function () use ($linha, $prospeccao, $usuarioId, $prospeccoes, $tipo, $designado): void {
                $this->respostas->gravar($linha, Delegacao::PENDENTE, new Resposta(Delegacao::ACEITA), $usuarioId);

                if ($tipo === Delegacao::EXECUCAO) {
                    $prospeccoes->gravarResponsavelPelaExecucao(
                        $prospeccao['id'],
                        $designado,
                        $this->relogio->agora(),
                        (string) ($linha['motivo_da_troca'] ?? '')
                    );

                    return;
                }

                $prospeccoes->trocarLider($prospeccao['id'], $designado);
            }
        );
    }
}
