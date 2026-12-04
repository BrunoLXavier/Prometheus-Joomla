<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao\Porta;

/**
 * Porta das siglas das raízes do CNPJ (RF-ORG-006): uma por raiz, única sem diferença de maiúsculas, reservada para
 * sempre.
 */
interface SiglasDasRaizes
{
    /** reservar() gravou a sigla. */
    public const RESERVADA = 'reservada';

    /** reservar() recusou: a raiz já ganhou sigla (a chave da raiz colidiu). */
    public const RAIZ_OCUPADA = 'raiz_ocupada';

    /** reservar() recusou: a sigla já é de outra raiz (o índice da sigla colidiu). */
    public const SIGLA_OCUPADA = 'sigla_ocupada';

    /**
     * @param   string  $raiz  8 posições.
     */
    public function daRaiz(string $raiz): ?string;

    /**
     * A sigla da raiz como outra transação a confirmou: leitura que bloqueia, que não fica na foto da transação
     * aberta. Só depois de reservar() responder RAIZ_OCUPADA: a linha da raiz existe e o bloqueio fica nela. Depois
     * de SIGLA_OCUPADA a raiz não tem linha, e a leitura bloquearia a lacuna do índice, que pode dar impasse (1213)
     * com a próxima reserva.
     *
     * @param   string  $raiz  8 posições.
     */
    public function daRaizConfirmada(string $raiz): ?string;

    /**
     * Grava a sigla da raiz. O índice único do banco decide a corrida: duas gravações ao mesmo tempo com a mesma sigla
     * ou para a mesma raiz, só uma fica.
     *
     * @return  string  RESERVADA, RAIZ_OCUPADA ou SIGLA_OCUPADA.
     */
    public function reservar(string $raiz, string $sigla): string;
}
