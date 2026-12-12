<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * A recusa (RF-DEL-008): quem recebeu recusa com motivo; o Líder continua o mesmo, o designado continua no fim da fila
 * (especificação) e quem delegou recebe o aviso.
 */
final class Recusar
{
    public function __construct(
        private readonly PortasDaDelegacao $portas,
        private readonly RespostaDaDelegacao $respostas
    ) {
    }

    /**
     * @throws  DelegacaoRecusada
     */
    public function executar(int $id, string $motivo, int $usuarioId): void
    {
        $linha  = DelegacaoDoDesignado::de($this->portas, $id, $usuarioId);
        $motivo = Delegacao::texto($motivo, DelegacaoRecusada::SEM_MOTIVO);

        $this->portas->trilha->transacao->executar(function () use ($linha, $motivo, $usuarioId): void {
            $resposta = new Resposta(Delegacao::RECUSADA, $motivo);
            $this->respostas->gravar($linha, Delegacao::PENDENTE, $resposta, $usuarioId);
        });

        $this->portas->avisos->recusada($id);
    }
}
