<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao\Porta;

/**
 * O que as demandas pedem às Prospecções (pelo serviço público delas). As recusas saem como \DomainException, com a
 * mensagem já traduzida.
 */
interface ProspeccoesDaDemanda
{
    /**
     * Cria a prospecção em Triagem.
     *
     * @param   array{empresa_id: int, porta_entrada: string, lider_id: int, demanda_id: int,
     *                pessoas: list<array<string, mixed>>}  $dados
     *
     * @return  int  O id da prospecção.
     */
    public function criar(array $dados): int;

    /**
     * @param   array{resultado_aderencia: string, area: string, areas_apoio: list<string>,
     *                natureza: string, trl_inicial: int|null}  $resultado  O TRL inicial só entra se a prospecção
     *                                                                       não tem.
     */
    public function qualificar(int $id, array $resultado): void;

    /** O status da prospecção; null se ela não existe. */
    public function status(int $id): ?string;

    /** Se a prospecção é da mesma raiz do CNPJ da empresa e está encerrada. */
    public function anteriorValida(int $empresaId, int $anteriorId): bool;
}
