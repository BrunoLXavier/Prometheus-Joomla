<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta;

use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;

/**
 * Porta das filas das áreas (tabelas fila e fila_posicao).
 */
interface FilasDasAreas
{
    /**
     * @return  Fila  A fila da área e do tipo, criada vazia se ainda não existe (área nova no domínio).
     */
    public function fila(ChaveDaFila $chave): Fila;

    /**
     * @return  Fila|null  A fila da área e do tipo; null se ainda não existe (nada é criado).
     */
    public function existente(ChaveDaFila $chave): ?Fila;

    /**
     * @throws  FilaRecusada  FILA_INEXISTENTE.
     */
    public function porId(int $id): Fila;

    /**
     * @return  array<string, ChaveDaFila>  As filas em que o colaborador está, pelo texto da chave.
     */
    public function filasDe(int $colaboradorId): array;

    /**
     * Grava a ordem nova e sobe a versão, só se a versão gravada ainda é a que a fila leu.
     *
     * @throws  FilaRecusada  VERSAO_DESATUALIZADA: outra gravação mudou a fila nesse meio-tempo.
     */
    public function gravar(Fila $fila): void;
}
