<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair de Demanda(s) Identificada(s) para Definir fomento (manual, seção 4.3): a
 * estimativa rápida (faixa mínima e máxima e prazo em meses, RN-62), a data da apresentação formal (RN-65), que a
 * trilha simplificada dispensa (RN-67), a justificativa estratégica, só com o Valor abaixo do mínimo (RN-12), e o
 * Valor da prospecção calculado: a faixa completa e convertível à moeda base (RN-76, decisão 9D).
 */
final class RequisitosDaSolucaoTecnica
{
    public const ESTIMATIVA_RAPIDA         = 'estimativa_rapida';
    public const DATA_APRESENTACAO_FORMAL  = 'data_apresentacao_formal';
    public const JUSTIFICATIVA_ESTRATEGICA = 'justificativa_estrategica';
    public const VALOR_DA_PROSPECCAO       = 'valor_da_prospeccao';

    /** Código => seção da ficha onde se preenche. */
    public const SECOES = [
        self::ESTIMATIVA_RAPIDA         => 'solucao_tecnica',
        self::DATA_APRESENTACAO_FORMAL  => 'solucao_tecnica',
        self::JUSTIFICATIVA_ESTRATEGICA => 'solucao_tecnica',
        self::VALOR_DA_PROSPECCAO       => 'solucao_tecnica',
    ];

    /** Os que a trilha simplificada dispensa (a marca do requisito nas Regras). */
    public const DISPENSAVEIS_PELA_TRILHA = [self::DATA_APRESENTACAO_FORMAL];

    /**
     * @return  array<string, bool>  Código => cumprido; nenhum sem a Solução técnica na foto.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        $solucao = $foto->solucaoTecnica;

        if ($solucao === null) {
            return array_fill_keys(array_keys(self::SECOES), false);
        }

        return [
            self::ESTIMATIVA_RAPIDA         => $solucao->estimativa->completa(),
            self::DATA_APRESENTACAO_FORMAL  => $solucao->dataFormal !== '',
            self::JUSTIFICATIVA_ESTRATEGICA => $solucao->justificativa !== '' || !$solucao->pedeJustificativa(),
            self::VALOR_DA_PROSPECCAO       => $solucao->valor()->calculado(),
        ];
    }

    /**
     * @return  list<string>  Os requisitos que não se aplicam: a justificativa, com o Valor no mínimo ou acima (RN-12).
     */
    public static function naoSeAplicam(FotoDaProspeccao $foto): array
    {
        $solucao = $foto->solucaoTecnica;

        return $solucao !== null && !$solucao->pedeJustificativa() ? [self::JUSTIFICATIVA_ESTRATEGICA] : [];
    }
}
