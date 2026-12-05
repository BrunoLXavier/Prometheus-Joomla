<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta;

/**
 * Porta da carga do colaborador (RN-34, RN-35, RN-78, D-18): calculada a partir das prospecções e dos projetos, nunca
 * digitada. Até a entrega 3 não há prospecção no sistema, ninguém conta, e a resposta é "sem dado" (null), que a tela
 * mostra como "—".
 */
interface CargaDoColaborador
{
    /**
     * @param   list<int>  $ids  Os colaboradores.
     *
     * @return  array<int, array<string, int|null>>  Colaborador => tipo da fila (conducao: prospecções abertas em
     *                                               que é Líder; execucao: projetos em execução de que é Responsável)
     *                                               => quantos; null sem dado.
     */
    public function cargas(array $ids): array;
}
