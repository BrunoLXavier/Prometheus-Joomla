<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * As delegações e as respostas. A linha é um array com id, prospeccao_id, tipo, colaborador_id (0 sem designado),
 * area, situacao, origem, delegado_por e delegado_em (UTC).
 */
interface RepositorioDeDelegacoes
{
    /**
     * @return  array<string, mixed>|null
     */
    public function delegacao(int $id): ?array;

    /**
     * @param   bool    $travar  Leitura que trava a linha (a prospecção que muda de status), na última versão
     *                           confirmada; a aberta gravada por outra transação depois da primeira leitura desta
     *                           desfaz esta transação inteira.
     * @param   string  $tipo    Delegacao::TIPOS.
     *
     * @return  array<string, mixed>|null  A pendente ou a sugestão aberta da prospecção no tipo (uma só, pelo banco).
     *
     * @throws  DelegacaoRecusada  SIMULTANEA: com $travar, a linha mudou no meio (o banco desfez a transação).
     */
    public function aberta(int $prospeccaoId, bool $travar = false, string $tipo = Delegacao::CONDUCAO): ?array;

    /**
     * @param   array<string, mixed>  $linha  As colunas da delegação.
     *
     * @return  int  O id.
     *
     * @throws  DelegacaoRecusada  PENDENTE_EXISTENTE: outra pendente ou sugestão aberta da prospecção já foi gravada.
     */
    public function inserir(array $linha): int;

    /**
     * Muda a situação só se ainda é a esperada (a resposta que chega depois de outra não muda nada).
     *
     * @param   int  $colaboradorId  O designado que assume a sugestão; 0 mantém o gravado.
     *
     * @return  bool  Se mudou.
     */
    public function mudarSituacao(int $id, string $de, string $para, int $colaboradorId = 0): bool;

    public function responder(int $delegacaoId, string $situacao, ?string $motivo, int $usuarioId): void;

    /**
     * @param   list<int>    $colaboradorIds
     * @param   bool         $travar          Leitura que trava as linhas (dentro da transação da delegação).
     * @param   string|null  $tipo            Delegacao::TIPOS; null conta as dos dois tipos.
     *
     * @return  array<int, int>  Colaborador => delegações pendentes para ele.
     */
    public function pendentesPara(
        array $colaboradorIds,
        bool $travar = false,
        ?string $tipo = Delegacao::CONDUCAO
    ): array;
}
