<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

use Prometheus\Biblioteca\Bloqueio\Posse;

/**
 * A gravação mudaria uma fila que outra pessoa está reordenando (ponto de atenção 5): recusada sem gravar nada, até a
 * reserva acabar (Concluir ou o prazo do bloqueio).
 */
final class FilaReservada extends \DomainException
{
    public function __construct(public readonly ChaveDaFila $chave, public readonly Posse $posse)
    {
        parent::__construct('FILA_RESERVADA');
    }
}
