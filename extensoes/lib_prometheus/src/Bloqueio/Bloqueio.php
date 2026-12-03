<?php

namespace Prometheus\Biblioteca\Bloqueio;

/**
 * Porta do bloqueio de edição (RF-BAS-003 a 007): toda escrita num registro exige a posse de quem escreve.
 */
interface Bloqueio
{
    /**
     * @param   string  $contexto  com_prometheus_<capacidade>.<entidade>.
     * @param   int     $id        Registro.
     *
     * @return  Posse|null  Quem tem o registro aberto para edição; null se ninguém.
     */
    public function de(string $contexto, int $id): ?Posse;

    /**
     * @param   string  $contexto   com_prometheus_<capacidade>.<entidade>.
     * @param   int     $id         Registro.
     * @param   int     $usuarioId  Quem quer escrever.
     *
     * @throws  SemBloqueio  O registro não está aberto para edição por esse usuário.
     */
    public function exigir(string $contexto, int $id, int $usuarioId): void;
}
