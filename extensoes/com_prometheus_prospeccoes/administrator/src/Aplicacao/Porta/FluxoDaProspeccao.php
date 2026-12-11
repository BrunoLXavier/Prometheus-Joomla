<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Transicao;

/**
 * O fluxo "Prospecção" do com_workflow: estágios pelo código do status e transições com a conferência dos requisitos.
 */
interface FluxoDaProspeccao
{
    /**
     * Põe a prospecção nova no estágio inicial (Triagem).
     */
    public function iniciar(int $id): void;

    public function transicao(int $transicaoId): ?Transicao;

    /**
     * @return  int|null  A transição de exceção que leva ao status; null se não há.
     */
    public function excecaoPara(string $status): ?int;

    /**
     * Executa a transição com a conferência dos requisitos e o histórico.
     *
     * @return  bool  Se foi feita.
     */
    public function executar(int $id, int $transicaoId): bool;
}
