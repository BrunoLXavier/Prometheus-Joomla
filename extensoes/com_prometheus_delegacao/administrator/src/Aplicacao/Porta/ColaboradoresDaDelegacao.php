<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

/**
 * Os colaboradores e a fila de condução de cada área, pelo serviço público dos Colaboradores.
 */
interface ColaboradoresDaDelegacao
{
    /**
     * @return  array{id: int, nome: string, usuarioId: int, situacao: string, aptoConduzir: bool, area: string}|null
     */
    public function colaborador(int $id): ?array;

    /**
     * @return  int  O colaborador da conta; 0 se a conta não é de um colaborador.
     */
    public function doUsuario(int $usuarioId): int;

    /**
     * @return  list<int>  A fila de condução da área, na ordem.
     */
    public function fila(string $area): array;

    /**
     * O designado vai ao fim da fila de condução da área (RF-DEL-005), na transação de quem chama.
     *
     * @throws  \DomainException  Recusa da fila (traduzida).
     */
    public function designar(int $colaboradorId, string $area): void;
}
