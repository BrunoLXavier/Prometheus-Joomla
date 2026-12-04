<?php

namespace Prometheus\Component\Empresas\Administrator\Dominio;

/**
 * Indicação de empresa nova (RN-25), calculada pela raiz do CNPJ: nova quando nenhuma empresa da raiz tem contrato
 * anterior ativo nem prospecção Aceita nos últimos anos do parâmetro cliente.anos_cliente_novo. Até a entrega 3 a
 * contagem das prospecções Aceitas é zero.
 */
final class EmpresaNova
{
    /**
     * @param   bool                     $nova                Se a empresa é nova.
     * @param   \DateTimeImmutable|null  $contratoMaisRecente  O contrato do período que a faz não ser nova; null se
     *                                                        não há.
     * @param   int                      $prospeccoesAceitas  As prospecções Aceitas da raiz no período.
     * @param   int                      $anos                O período, em anos.
     */
    private function __construct(
        public readonly bool $nova,
        public readonly ?\DateTimeImmutable $contratoMaisRecente,
        public readonly int $prospeccoesAceitas,
        public readonly int $anos
    ) {
    }

    /**
     * @param   list<\DateTimeImmutable>  $contratos           Datas dos contratos anteriores ativos da raiz.
     * @param   int                       $prospeccoesAceitas  Prospecções Aceitas da raiz desde o início do período.
     * @param   \DateTimeImmutable        $inicio              Primeiro dia do período (hoje menos os anos).
     * @param   int                       $anos                Os anos do parâmetro.
     */
    public static function calcular(
        array $contratos,
        int $prospeccoesAceitas,
        \DateTimeImmutable $inicio,
        int $anos
    ): self {
        $noPeriodo = array_filter($contratos, fn (\DateTimeImmutable $d): bool => $d >= $inicio);
        $recente   = $noPeriodo === [] ? null : max($noPeriodo);

        return new self($recente === null && $prospeccoesAceitas === 0, $recente, $prospeccoesAceitas, $anos);
    }

    /**
     * @param   \DateTimeImmutable  $hoje  O dia de hoje, à meia-noite, no fuso do sistema.
     * @param   int                 $anos  Os anos do parâmetro.
     *
     * @return  \DateTimeImmutable  O primeiro dia do período que conta.
     */
    public static function inicioDoPeriodo(\DateTimeImmutable $hoje, int $anos): \DateTimeImmutable
    {
        return $hoje->modify('-' . max(0, $anos) . ' years');
    }
}
