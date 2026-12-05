<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;

/**
 * Reordenação manual de uma fila pela Coordenação (RN-37, decisão 4A, manual 7.2.16, regra 5): exige o motivo e a
 * reserva viva de quem reordena; a ordem nova tem as mesmas pessoas e parte da versão que a tela leu, senão é recusada
 * sem mudar nada. Com a ordem igual à automática, a Coordenação escolhe fixá-la ou voltar à automática (decisão 9C).
 * Grava e audita, com a ordem antes e depois e o motivo, numa transação só.
 */
final class ReordenarFila
{
    public function __construct(
        private readonly PortasDasFilas $portas,
        private readonly Transacao $transacao
    ) {
    }

    /**
     * @param   bool  $fixar  Com a ordem igual à automática, fixá-la como ajuste manual (decisão 9C).
     *
     * @return  bool  Se a fila mudou (a mesma ordem, com as mesmas marcas de ajuste, não grava nem audita).
     *
     * @throws  MotivoVazio | SemBloqueio | FilaRecusada
     */
    public function executar(PedidoDeReordenacao $pedido, int $usuarioId, bool $fixar = false): bool
    {
        $motivo = new Motivo($pedido->motivo);

        $this->portas->reserva->exigir($pedido->filaId, $usuarioId);

        $fila = $this->portas->filas->porId($pedido->filaId);
        $nova = $fila->reordenada($pedido->ordem, $pedido->versaoLida, $fixar);

        if ($nova->igual($fila)) {
            return false;
        }

        $evento = (new EventoDeAuditoria(
            $this->portas->reserva->contexto,
            $fila->id,
            AcaoAuditada::REORDENACAO_DA_FILA,
            $usuarioId
        ))->comValores(['ordem' => OrdemComoTexto::de($fila)], ['ordem' => OrdemComoTexto::de($nova)])
            ->comMotivo($motivo->texto);

        $this->transacao->executar(function () use ($nova, $evento): void {
            $this->portas->filas->gravar($nova);
            $this->portas->auditoria->registrar($evento);
        });

        return true;
    }
}
