<?php

namespace Prometheus\Component\Colaboradores\Administrator\Extension;

/**
 * Serviço público do com_prometheus_colaboradores para a entrega 3 (delegação, PA1), que o alcança por
 * bootComponent('com_prometheus_colaboradores') (ADR 0005), sem ler as tabelas. A classe Extension do componente o
 * implementa.
 */
interface ColaboradoresService
{
    /**
     * @return  array{id: int, nome: string, usuarioId: int, situacao: string, aptoConduzir: bool,
     *                aptoExecutar: bool, area: string}|null  O colaborador (usuarioId 0: sem conta de acesso; area: o
     *                código da área principal, vazio sem ela); null se não existe.
     */
    public function colaborador(int $id): ?array;

    /**
     * @return  int  O colaborador ligado à conta de acesso; 0 se a conta não é de um colaborador.
     */
    public function doUsuario(int $usuarioId): int;

    /**
     * @param   string  $area  Código da área de enquadramento.
     * @param   string  $tipo  conducao ou execucao.
     *
     * @return  list<int>  Os colaboradores da fila, na ordem (RN-37); vazia se a fila não existe.
     */
    public function fila(string $area, string $tipo): array;

    /**
     * @param   bool  $aptoConduzir  Só os aptos a conduzir (o Líder escolhido no registro da demanda).
     *
     * @return  list<array{id: int, rotulo: string}>  Os colaboradores ativos com o texto no nome.
     */
    public function buscar(string $texto, int $limite, bool $aptoConduzir = false): array;

    /**
     * O colaborador designado vai para o fim da fila da área, com a data da última designação (RF-DEL-005), na
     * transação de quem chama, com auditoria.
     *
     * @param   string  $area  Código da área de enquadramento.
     * @param   string  $tipo  conducao ou execucao.
     *
     * @throws  \DomainException  Fila inexistente, colaborador fora dela ou fila mudada ao mesmo tempo (traduzida).
     */
    public function designar(int $colaboradorId, string $area, string $tipo): void;
}
