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
     * @return  int|null  A transição do quadro (não a de exceção) entre os dois status; null se não há.
     */
    public function transicaoDoQuadro(string $de, string $para): ?int;

    /**
     * Se a pessoa executa a transição: core.execute.transition no ativo dela, que herda do componente (M19).
     */
    public function podeExecutar(int $transicaoId, int $usuarioId): bool;

    /**
     * Executa a transição com a conferência dos requisitos e o histórico.
     *
     * @return  bool  Se foi feita.
     */
    public function executar(int $id, int $transicaoId): bool;
}
