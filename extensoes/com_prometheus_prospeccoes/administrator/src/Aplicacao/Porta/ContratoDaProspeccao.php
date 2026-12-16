<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\PassagemAExecucao;

/**
 * O contrato da prospecção Aceita (C29, C31): a data de assinatura e o número, nas colunas da prospecção; a receita
 * prevista por ano, numa tabela própria (uma linha por ano civil, que se inativa quando sai da lista e se reativa
 * quando volta); o responsável e a data da delegação da execução. Os métodos que escrevem rodam dentro da transação
 * de quem chama.
 */
interface ContratoDaProspeccao
{
    /**
     * @return  PassagemAExecucao|null  O contrato, as fontes, o Valor e o valor final como estão gravados (dentro da
     *                                  transação, com o que ela já gravou); null sem a prospecção.
     */
    public function passagem(int $id): ?PassagemAExecucao;

    /**
     * @return  array<int, Dinheiro>  As receitas ativas: ano civil => valor, por ano.
     */
    public function receitas(int $id): array;

    /**
     * @param   array<string, string>  $partes  As partes do campo de dinheiro (moeda, valor, cotação e data).
     *
     * @throws  \DomainException  Moeda fora do cadastro, decimal inválido, cotação ausente ou inválida.
     */
    public function dinheiro(array $partes): Dinheiro;

    /**
     * @param   array<int, Dinheiro>  $receitas  As receitas que ficam ativas; as outras se inativam.
     */
    public function gravarReceitas(int $id, array $receitas): void;

    /**
     * @return  array{colaborador: int|null, data: string|null}  O responsável pela execução e a data da delegação
     *                                                            (AAAA-MM-DD), como estavam.
     */
    public function responsavel(int $id): array;

    public function gravarResponsavel(int $id, int $colaboradorId, string $data): void;
}
