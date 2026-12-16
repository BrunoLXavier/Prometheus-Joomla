<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * Os parceiros de PD&I da Proposta (C21), numa tabela própria: uma linha por empresa, que se inativa quando sai da
 * lista e se reativa quando volta. Os métodos que escrevem rodam dentro da transação de quem chama.
 */
interface ParceirosDePdi
{
    /**
     * @return  array<int, array{tipo: string, repasse: ?Dinheiro}>  Os parceiros ativos: empresa => tipo (código do
     *          domínio tipo_parceiro_pdi) e repasse (null sem).
     */
    public function ativos(int $id): array;

    /**
     * Se o código é um valor ativo do domínio tipo_parceiro_pdi.
     */
    public function tipoAtivo(string $codigo): bool;

    /**
     * @param   array<string, string>  $partes  As partes do campo de dinheiro (moeda, valor, cotação e data).
     *
     * @throws  \DomainException  Moeda fora do cadastro, decimal inválido, cotação ausente ou inválida.
     */
    public function dinheiro(array $partes): Dinheiro;

    /**
     * @param   array<int, array{tipo: string, repasse: ?Dinheiro}>  $parceiros  Os que ficam ativos; os outros se
     *          inativam.
     */
    public function gravar(int $id, array $parceiros): void;
}
