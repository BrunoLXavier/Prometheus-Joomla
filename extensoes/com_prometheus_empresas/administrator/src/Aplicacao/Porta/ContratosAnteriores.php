<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao\Porta;

/**
 * Porta dos contratos anteriores gravados (RF-ORG-004, RN-25).
 */
interface ContratosAnteriores
{
    /**
     * @param   int     $empresaId  Empresa do contrato.
     * @param   string  $origem     Código da origem.
     * @param   string  $numero     Número, como digitado.
     * @param   int     $exceto     O contrato que se grava (0 se é novo).
     *
     * @return  int|null  O contrato ativo de mesma empresa, origem e número; null se não há.
     */
    public function ativoComNumero(int $empresaId, string $origem, string $numero, int $exceto): ?int;

    /**
     * @param   string  $raiz  8 posições.
     *
     * @return  list<\DateTimeImmutable>  As datas dos contratos ativos de todas as empresas da raiz, à meia-noite no
     *                                    fuso do sistema.
     */
    public function datasAtivasDaRaiz(string $raiz): array;

    /**
     * @return  int|null  A empresa do contrato; null se o contrato não existe.
     */
    public function empresaDe(int $contratoId): ?int;
}
