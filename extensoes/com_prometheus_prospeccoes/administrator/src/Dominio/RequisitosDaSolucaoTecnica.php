<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair de Demanda(s) Identificada(s) para Definir fomento (manual, seção 4.3): a
 * estimativa rápida (faixa mínima e máxima e prazo em meses, RN-62), a data da apresentação formal (RN-65), que a
 * trilha simplificada dispensa (RN-67), e a justificativa estratégica, só com o Valor abaixo do mínimo (RN-12).
 */
final class RequisitosDaSolucaoTecnica
{
    public const ESTIMATIVA_RAPIDA         = 'estimativa_rapida';
    public const DATA_APRESENTACAO_FORMAL  = 'data_apresentacao_formal';
    public const JUSTIFICATIVA_ESTRATEGICA = 'justificativa_estrategica';

    /** Código => seção da ficha onde se preenche. */
    public const SECOES = [
        self::ESTIMATIVA_RAPIDA         => 'solucao_tecnica',
        self::DATA_APRESENTACAO_FORMAL  => 'solucao_tecnica',
        self::JUSTIFICATIVA_ESTRATEGICA => 'solucao_tecnica',
    ];

    /** Os que a trilha simplificada dispensa (a marca do requisito nas Regras). */
    public const DISPENSAVEIS_PELA_TRILHA = [self::DATA_APRESENTACAO_FORMAL];
}
