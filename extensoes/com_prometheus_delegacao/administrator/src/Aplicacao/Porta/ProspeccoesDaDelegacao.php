<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

/**
 * A prospecção, pelo serviço público das Prospecções.
 */
interface ProspeccoesDaDelegacao
{
    /**
     * @return  array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *                etapa: string, area: string, resultado: string, natureza: string, encerrada: bool,
     *                nomeDoStatus: string}|null
     */
    public function prospeccao(int $id): ?array;

    /**
     * @throws  \DomainException  Prospecção encerrada, aberta por outra pessoa ou colaborador inválido (traduzida).
     */
    public function trocarLider(int $id, int $colaboradorId): void;

    /**
     * @param   list<int>  $colaboradorIds
     *
     * @return  array<int, int>  Colaborador => prospecções que conduz a partir da Apresentação (RN-78).
     */
    public function cargaDeConducao(array $colaboradorIds): array;
}
