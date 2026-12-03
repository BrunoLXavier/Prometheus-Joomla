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
     * Apaga o registro e o que é só dele (como a associação com o estágio do fluxo). O caso de uso chama dentro da
     * transação em que audita.
     */
    public function excluir(int $id): void;
}
