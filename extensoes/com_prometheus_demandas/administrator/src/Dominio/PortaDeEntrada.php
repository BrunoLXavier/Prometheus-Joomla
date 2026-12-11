<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * A porta de entrada da demanda (RF-DEM-001, C03, C36, RN-22): na porta 4, a prospecção anterior é obrigatória,
 * encerrada e da mesma raiz do CNPJ; nas outras, não há anterior. A porta 5 pede a conta-alvo, que só chega com o
 * cadastro das contas-alvo: até lá, grava sem ela.
 */
final class PortaDeEntrada
{
    /** Valores protegidos do domínio porta_entrada de que o código depende. */
    public const REATIVACAO = 'porta_4';
    public const CONTA_ALVO = 'porta_5';

    /**
     * @param   bool  $anteriorValida  Se a anterior escolhida está encerrada e é da mesma raiz do CNPJ da empresa.
     *
     * @throws  DemandaRecusada
     */
    public static function conferir(string $porta, int $anteriorId, bool $anteriorValida): void
    {
        if (trim($porta) === '') {
            throw new DemandaRecusada(DemandaRecusada::SEM_PORTA);
        }

        if ($porta !== self::REATIVACAO) {
            return;
        }

        if ($anteriorId <= 0) {
            throw new DemandaRecusada(DemandaRecusada::SEM_ANTERIOR);
        }

        if (!$anteriorValida) {
            throw new DemandaRecusada(DemandaRecusada::ANTERIOR_INVALIDA);
        }
    }
}
