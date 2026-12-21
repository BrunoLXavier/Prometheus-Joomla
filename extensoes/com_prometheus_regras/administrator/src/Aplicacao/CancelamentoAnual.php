<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Parametro\Vigencia;

/**
 * O que a tela diz depois de cancelar a vigência de um parâmetro que vale por ano civil (decisão 2B): o início da
 * cancelada e a anterior, que vale até 31/12 e que a cópia automática de 01/01 continua.
 */
final class CancelamentoAnual
{
    public function __construct(
        public readonly \DateTimeImmutable $inicioDaCancelada,
        public readonly Vigencia $anterior
    ) {
    }
}
