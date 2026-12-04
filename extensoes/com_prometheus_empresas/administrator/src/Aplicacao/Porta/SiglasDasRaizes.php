<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao\Porta;

/**
 * Porta das siglas das raízes do CNPJ (RF-ORG-006): uma por raiz, única sem diferença de maiúsculas, reservada para
 * sempre.
 */
interface SiglasDasRaizes
{
    /**
     * @param   string  $raiz  8 posições.
     */
    public function daRaiz(string $raiz): ?string;

    /**
     * A sigla da raiz como outra transação a confirmou: leitura que bloqueia, que não fica na foto da transação
     * aberta. Só depois de reservar() recusar, quando a linha já existe (sem lacuna para bloquear).
     *
     * @param   string  $raiz  8 posições.
     */
    public function daRaizConfirmada(string $raiz): ?string;

    /**
     * Grava a sigla da raiz. O índice único do banco decide a corrida: duas gravações ao mesmo tempo com a mesma sigla
     * ou para a mesma raiz, só uma fica.
     *
     * @return  bool  false se a sigla já é de outra raiz ou se a raiz já ganhou sigla.
     */
    public function reservar(string $raiz, string $sigla): bool;
}
