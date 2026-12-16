<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;

/**
 * Os colaboradores e as filas de condução e de execução de cada área, pelo serviço público dos Colaboradores.
 */
interface ColaboradoresDaDelegacao
{
    /**
     * @return  array{id: int, nome: string, usuarioId: int, situacao: string, aptoConduzir: bool, aptoExecutar: bool,
     *                area: string}|null
     */
    public function colaborador(int $id): ?array;

    /**
     * @return  int  O colaborador da conta; 0 se a conta não é de um colaborador.
     */
    public function doUsuario(int $usuarioId): int;

    /**
     * @param   string  $tipo  Delegacao::TIPOS: a fila de condução ou a de execução.
     *
     * @return  list<int>  A fila da área, na ordem.
     */
    public function fila(string $area, string $tipo = Delegacao::CONDUCAO): array;

    /**
     * O designado vai ao fim da fila da área (RF-DEL-005), na transação de quem chama.
     *
     * @param   string  $tipo  Delegacao::TIPOS.
     *
     * @throws  \DomainException  Recusa da fila (traduzida).
     */
    public function designar(int $colaboradorId, string $area, string $tipo = Delegacao::CONDUCAO): void;
}
