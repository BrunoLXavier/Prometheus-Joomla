<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

/**
 * Serviço público das Prospecções (bootComponent('com_prometheus_prospeccoes')), para as Demandas e a Delegação.
 * Quem chama age como o usuário conectado; as recusas saem como \DomainException com a mensagem já traduzida.
 */
interface ProspeccoesService
{
    /**
     * Cria a prospecção em Triagem (RF-PRO-001, RN-04).
     *
     * @param   array{empresa_id: int, porta_entrada: string, lider_id: int, demanda_id?: int}  $dados
     *
     * @return  int  O id da prospecção.
     *
     * @throws  \DomainException  Empresa inativa, sem Líder ou sem porta.
     */
    public function criar(array $dados): int;

    /**
     * Grava o resultado do questionário de qualificação (RF-DEM-014).
     *
     * @param   array{resultado_aderencia: string, area: string, areas_apoio: list<string>, natureza: string}
     *          $resultado
     *
     * @throws  \DomainException  Prospecção encerrada ou aberta por outra pessoa.
     */
    public function qualificar(int $id, array $resultado): void;

    /**
     * @return  array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *                etapa: string, area: string, temperatura: string, abertura: string, situacao: string}|null
     */
    public function prospeccao(int $id): ?array;

    /**
     * Troca o Líder (o aceite da delegação, RN-02).
     *
     * @throws  \DomainException  Prospecção encerrada ou aberta por outra pessoa.
     */
    public function trocarLider(int $id, int $colaboradorId): void;

    /**
     * @param   list<int>  $colaboradorIds
     *
     * @return  array<int, int>  Colaborador => prospecções ativas em que é Líder, a partir da Apresentação (RN-78).
     */
    public function cargaDeConducao(array $colaboradorIds): array;
}
