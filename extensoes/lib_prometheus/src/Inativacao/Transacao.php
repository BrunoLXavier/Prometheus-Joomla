<?php

namespace Prometheus\Biblioteca\Inativacao;

/**
 * Porta da transação do banco: o trabalho confirma inteiro ou nada fica (a gravação e a auditoria dela).
 */
interface Transacao
{
    /**
     * @throws  \Throwable  O que o trabalho lançar, depois de desfeito.
     */
    public function executar(\Closure $trabalho): void;
}
