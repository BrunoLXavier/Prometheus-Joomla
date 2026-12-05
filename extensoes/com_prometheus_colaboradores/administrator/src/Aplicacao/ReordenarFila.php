<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;

/**
 * Reordenação manual de uma fila pela Coordenação (RN-37, decisão 4A, manual 7.2.16, regra 5): exige o motivo e a
 * reserva viva de quem reordena; a ordem nova tem as mesmas pessoas e parte da versão que a tela leu, senão é recusada
 * sem mudar nada. Grava e audita, com a ordem antes e depois e o motivo, numa transação só.
 */
final class ReordenarFila
{
    public function __construct(
        private readonly PortasDasFilas $portas,
        private readonly CadastroDeColaboradores $cadastro,
        private readonly Transacao $transacao
    ) {
    }

    /**
     * @return  bool  Se a ordem mudou (a mesma ordem não grava nem audita).
     *
     * @throws  MotivoVazio | SemBloqueio | FilaRecusada
     */
    public function executar(PedidoDeReordenacao $pedido, int $usuarioId): bool
    {
        $motivo = new Motivo($pedido->motivo);

        $this->portas->reserva->exigir($pedido->filaId, $usuarioId);

        $fila = $this->portas->filas->porId($pedido->filaId);
        $nova = $fila->reordenada($pedido->ordem, $pedido->versaoLida);

        if ($nova->mesmaOrdem($fila)) {
            return false;
        }

        $ordem  = new OrdemComoTexto($this->cadastro);
        $evento = (new EventoDeAuditoria(
            $this->portas->reserva->contexto,
            $fila->id,
            AcaoAuditada::REORDENACAO_DA_FILA,
            $usuarioId
        ))->comValores(['ordem' => $ordem->de($fila)], ['ordem' => $ordem->de($nova)])->comMotivo($motivo->texto);

        $this->transacao->executar(function () use ($nova, $evento): void {
            $this->portas->filas->gravar($nova);
            $this->portas->auditoria->registrar($evento);
        });

        return true;
    }
}
