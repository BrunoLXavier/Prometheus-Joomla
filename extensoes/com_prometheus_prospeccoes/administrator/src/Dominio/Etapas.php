<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * As 7 etapas da prospecção (manual, seção 7.4) e o status de cada uma: as seis primeiras têm um status cada; a
 * etapa 7, "Encerramento", junta os quatro status finais. Os nomes saem do domínio etapa_prospeccao, pelo código.
 */
final class Etapas
{
    public const TRIAGEM                = 'triagem';
    public const APRESENTACAO           = 'apresentacao';
    public const DEMANDAS_IDENTIFICADAS = 'demandas_identificadas';
    public const DEFINIR_FOMENTO        = 'definir_fomento';
    public const PROPOSTA_EM_ELABORACAO = 'proposta_em_elaboracao';
    public const EM_AVALIACAO           = 'em_avaliacao';
    public const ENCERRAMENTO           = 'encerramento';

    public const ACEITA       = 'aceita';
    public const RECUSADA     = 'recusada';
    public const DESISTENCIA  = 'desistencia';
    public const NAO_ADERENTE = 'nao_aderente';

    /** As etapas na ordem da régua. */
    public const ORDEM = [
        self::TRIAGEM, self::APRESENTACAO, self::DEMANDAS_IDENTIFICADAS, self::DEFINIR_FOMENTO,
        self::PROPOSTA_EM_ELABORACAO, self::EM_AVALIACAO, self::ENCERRAMENTO,
    ];

    /** Os status finais, todos na etapa Encerramento. */
    public const FINAIS = [self::ACEITA, self::RECUSADA, self::DESISTENCIA, self::NAO_ADERENTE];

    /** Os status finais sem conversão, que pedem a causa principal (RN-21). */
    public const SEM_CONVERSAO = [self::RECUSADA, self::DESISTENCIA, self::NAO_ADERENTE];

    /** As seções da ficha que ainda se editam numa prospecção em status final (RN-72, decisão 6C). */
    public const SECOES_EDITAVEIS_NO_FINAL = ['observacoes'];

    /** As seções que só existem na Aceita, a passagem à execução (RN-72, decisão 5C): o contrato e as receitas. */
    public const SECOES_DA_ACEITA = ['contrato'];

    /**
     * As transições do quadro que saem de cada status, na ordem dos botões: a primeira leva adiante (a Aceita, na
     * etapa 6); as outras encerram sem conversão. A transição fora do quadro (RF-PRO-012) não está aqui.
     */
    public const SAIDAS = [
        self::TRIAGEM                => [self::APRESENTACAO, self::NAO_ADERENTE, self::DESISTENCIA],
        self::APRESENTACAO           => [self::DEMANDAS_IDENTIFICADAS, self::DESISTENCIA],
        self::DEMANDAS_IDENTIFICADAS => [self::DEFINIR_FOMENTO, self::RECUSADA, self::DESISTENCIA],
        self::DEFINIR_FOMENTO        => [self::PROPOSTA_EM_ELABORACAO, self::DESISTENCIA],
        self::PROPOSTA_EM_ELABORACAO => [self::EM_AVALIACAO, self::DESISTENCIA],
        self::EM_AVALIACAO           => [self::ACEITA, self::RECUSADA, self::DESISTENCIA],
    ];

    /** Todos os status, na ordem dos estágios do fluxo. */
    public const STATUS = [
        self::TRIAGEM, self::APRESENTACAO, self::DEMANDAS_IDENTIFICADAS, self::DEFINIR_FOMENTO,
        self::PROPOSTA_EM_ELABORACAO, self::EM_AVALIACAO, ...self::FINAIS,
    ];

    /**
     * @return  string  Código da etapa do status.
     *
     * @throws  \InvalidArgumentException  Status desconhecido.
     */
    public static function etapa(string $status): string
    {
        if (\in_array($status, self::FINAIS, true)) {
            return self::ENCERRAMENTO;
        }

        if (!\in_array($status, self::ORDEM, true)) {
            throw new \InvalidArgumentException('status: ' . $status);
        }

        return $status;
    }

    /**
     * @return  int  Posição da etapa do status na régua, de 1 a 7.
     */
    public static function numero(string $status): int
    {
        return (int) array_search(self::etapa($status), self::ORDEM, true) + 1;
    }

    /**
     * @return  string|null  O status a que leva a saída principal do quadro: o da etapa seguinte e, em Em avaliação, a
     *                       Aceita; null nos finais.
     */
    public static function principal(string $status): ?string
    {
        return self::SAIDAS[$status][0] ?? null;
    }

    /**
     * Se a saída do quadro leva o status a um final sem conversão (a janela de encerramento, decisão 3A).
     */
    public static function saidaSemConversao(string $status, string $para): bool
    {
        return \in_array($para, self::SEM_CONVERSAO, true) && \in_array($para, self::SAIDAS[$status] ?? [], true);
    }

    public static function final(string $status): bool
    {
        return \in_array($status, self::FINAIS, true);
    }

    /**
     * Se a seção da ficha se edita no status: todas as das etapas antes do encerramento; no status final, só as
     * Observações; na Aceita, também o contrato, que só existe nela.
     */
    public static function secaoEditavel(string $status, string $secao): bool
    {
        return self::recusaDaSecao($status, $secao) === '';
    }

    /**
     * @return  string  O código da recusa (ProspeccaoRecusada) de quem edita a seção no status; '' quando edita.
     */
    public static function recusaDaSecao(string $status, string $secao): string
    {
        return match (true) {
            \in_array($secao, self::SECOES_DA_ACEITA, true)       => $status === self::ACEITA
                ? '' : ProspeccaoRecusada::SO_NA_ACEITA,
            !self::final($status), \in_array($secao, self::SECOES_EDITAVEIS_NO_FINAL, true) => '',
            $status === self::ACEITA                              => ProspeccaoRecusada::ACEITA_TRAVADA,
            default                                               => ProspeccaoRecusada::SO_OBSERVACOES,
        };
    }
}
