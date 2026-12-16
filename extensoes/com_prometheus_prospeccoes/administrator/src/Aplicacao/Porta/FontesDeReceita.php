<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * O valor por fonte de receita da prospecção (C23, RN-28), numa tabela própria: uma linha por fonte, que se inativa
 * quando sai da lista e se reativa quando volta. Os métodos que escrevem rodam dentro da transação de quem chama.
 */
interface FontesDeReceita
{
    /**
     * @return  array<string, Dinheiro>  As fontes ativas: código do domínio fonte_receita => valor.
     */
    public function ativas(int $id): array;

    /**
     * Se o código é um valor ativo do domínio fonte_receita.
     */
    public function fonteAtiva(string $codigo): bool;

    /**
     * @param   array<string, string>  $partes  As partes do campo de dinheiro (moeda, valor, cotação e data).
     *
     * @throws  \DomainException  Moeda fora do cadastro, decimal inválido, cotação ausente ou inválida.
     */
    public function dinheiro(array $partes): Dinheiro;

    /**
     * @param   array<string, Dinheiro>  $fontes  As fontes que ficam ativas; as outras se inativam.
     */
    public function gravar(int $id, array $fontes): void;
}
