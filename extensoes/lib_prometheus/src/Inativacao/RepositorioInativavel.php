<?php

namespace Prometheus\Biblioteca\Inativacao;

use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\Situacao;

/**
 * Porta dos registros que se inativam e reativam (RD-10, RF-BAS-001).
 */
interface RepositorioInativavel
{
    /**
     * @throws  RegistroInexistente
     */
    public function situacao(int $id): Situacao;

    /**
     * Valor de que o código depende (RD-19): não se inativa nem se exclui. Falso para tabela sem a coluna.
     *
     * @throws  RegistroInexistente
     */
    public function protegido(int $id): bool;

    /**
     * @param   int       $id  Registro.
     * @param   Situacao  $s   Situação nova.
     * @param   Motivo    $m   Por que muda; o da inativação fica no registro, o da reativação só na auditoria.
     */
    public function mudarSituacao(int $id, Situacao $s, Motivo $m): void;
}
