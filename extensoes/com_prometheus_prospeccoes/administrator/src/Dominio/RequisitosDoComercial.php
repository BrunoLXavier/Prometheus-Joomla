<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair de Definir fomento para Proposta em elaboração (manual, seção 4.4, RN-28): a
 * contratação diferente de "A definir", o papel de cada empresa e o valor por fonte de receita, com a soma igual ao
 * Valor da prospecção.
 */
final class RequisitosDoComercial
{
    public const CONTRATACAO_DEFINIDA  = 'contratacao_definida';
    public const PAPEL_DE_CADA_EMPRESA = 'papel_de_cada_empresa';
    public const VALOR_POR_FONTE       = 'valor_por_fonte';

    /** Código => seção da ficha onde se preenche; o papel, na janela Empresas. */
    public const SECOES = [
        self::CONTRATACAO_DEFINIDA  => 'comercial',
        self::PAPEL_DE_CADA_EMPRESA => 'empresas',
        self::VALOR_POR_FONTE       => 'comercial',
    ];
}
