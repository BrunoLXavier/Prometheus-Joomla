<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Bloqueio\PrazoDoBloqueio;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaReservada;

/**
 * A reserva de uma fila para quem a reordena (manual 7.2.16, regra 5): o bloqueio de edição da Base sobre a fila.
 * Enquanto ela está viva, só quem a tem muda a fila; a vencida pelo prazo do bloqueio não segura mais nada.
 */
final class ReservaDasFilas
{
    /**
     * @param   Bloqueio              $bloqueio  O bloqueio de edição, com a tabela das filas.
     * @param   string                $contexto  Contexto da fila (com_prometheus_colaboradores.fila).
     * @param   PrazoDoBloqueio|null  $prazo     O prazo de agora; null se nenhuma reserva vence.
     */
    public function __construct(
        private readonly Bloqueio $bloqueio,
        public readonly string $contexto,
        private readonly ?PrazoDoBloqueio $prazo
    ) {
    }

    /**
     * @throws  FilaReservada  Outra pessoa tem a reserva viva da fila.
     */
    public function conferirLivre(Fila $fila, int $usuarioId): void
    {
        $posse = $this->bloqueio->de($this->contexto, $fila->id);

        if ($posse === null || $posse->usuarioId === $usuarioId || $this->prazo?->venceu($posse)) {
            return;
        }

        throw new FilaReservada($fila->chave, $posse);
    }

    /**
     * @throws  SemBloqueio  Quem reordena não tem a reserva viva da fila.
     */
    public function exigir(int $filaId, int $usuarioId): void
    {
        $this->bloqueio->exigir($this->contexto, $filaId, $usuarioId);
    }
}
