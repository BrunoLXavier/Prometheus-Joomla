<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * Grava o fim de uma delegação (ou de uma sugestão), na transação de quem chama: a situação só muda se ainda é a
 * esperada, e a resposta que chega depois de outra (o aceite depois do cancelamento) é recusada sem mudar nada.
 */
final class RespostaDaDelegacao
{
    public function __construct(private readonly PortasDaDelegacao $portas)
    {
    }

    /**
     * @param   array<string, mixed>  $linha  A delegação lida.
     *
     * @throws  DelegacaoRecusada  NAO_PENDENTE ou SUGESTAO_ENCERRADA: já respondida, cancelada ou assumida.
     */
    public function gravar(array $linha, string $de, Resposta $resposta, int $usuarioId): void
    {
        $id = (int) $linha['id'];

        if (!$this->portas->delegacoes->mudarSituacao($id, $de, $resposta->situacao, $resposta->colaboradorId)) {
            throw new DelegacaoRecusada(
                $de === Delegacao::SUGERIDA ? DelegacaoRecusada::SUGESTAO_ENCERRADA : DelegacaoRecusada::NAO_PENDENTE
            );
        }

        $this->portas->delegacoes->responder($id, $resposta->situacao, $resposta->motivo, $usuarioId);

        $depois = ['situacao' => $resposta->situacao, 'motivo' => $resposta->motivo];

        if ($resposta->colaboradorId > 0) {
            $depois['colaborador_id'] = $resposta->colaboradorId;
        }

        $this->portas->trilha->auditar($id, AcaoAuditada::ALTERACAO, $usuarioId, [['situacao' => $de], $depois]);
    }
}
