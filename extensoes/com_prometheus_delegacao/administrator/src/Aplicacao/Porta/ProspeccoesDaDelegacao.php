<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

/**
 * A prospecção, a passagem à execução e as cargas, pelo serviço público das Prospecções.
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

    /**
     * @param   list<int>  $colaboradorIds
     *
     * @return  array<int, int>  Colaborador => prospecções Aceitas de que é o responsável pela execução (RN-35).
     */
    public function cargaDeExecucao(array $colaboradorIds): array;

    /**
     * Se a passagem à execução está completa (RN-30): Aceita, data de assinatura, valor por fonte e receita por ano.
     */
    public function passagemCompleta(int $id): bool;

    /**
     * @return  array{colaboradorId: int, data: string}|null  O responsável pela execução já aceita e a data da
     *          delegação (AAAA-MM-DD, C31); null sem execução aceita.
     */
    public function responsavelPelaExecucao(int $id): ?array;

    /**
     * Grava o responsável pela execução e a data da delegação (C31), na transação de quem chama (o aceite).
     *
     * @param   \DateTimeImmutable  $quando         O instante do aceite; a data é a do dia no fuso do site.
     * @param   string              $motivoDaTroca  Na troca do responsável, o motivo, que vai para a trilha da
     *                                              prospecção (RN-35, decisão 4C); vazio na primeira delegação.
     *
     * @throws  \DomainException  Prospecção fora da Aceita, passagem incompleta, colaborador inativo ou prospecção
     *                            aberta por outra pessoa (traduzida).
     */
    public function gravarResponsavelPelaExecucao(
        int $id,
        int $colaboradorId,
        \DateTimeImmutable $quando,
        string $motivoDaTroca = ''
    ): void;
}
