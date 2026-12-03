<?php

namespace Prometheus\Biblioteca\ExclusaoDefinitiva;

use Prometheus\Biblioteca\Inativacao\RegistroInexistente;

/**
 * Porta dos registros que admitem exclusão definitiva (RD-14).
 */
interface RepositorioExcluivel
{
    /**
     * @return  array<string, mixed>|null  Os valores do registro, para o "antes" da auditoria; null se não existe.
     */
    public function dados(int $id): ?array;

    /**
     * @throws  RegistroInexistente
     */
    public function protegido(int $id): bool;

    /**
     * Apaga o registro e roda $naMesmaTransacao (a auditoria) numa só transação: falhou um, nada fica.
     *
     * @param   int       $id                Registro.
     * @param   \Closure  $naMesmaTransacao  Trabalho que confirma ou desfaz junto com a exclusão.
     */
    public function excluir(int $id, \Closure $naMesmaTransacao): void;
}
