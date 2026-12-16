<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair de Definir fomento para Proposta em elaboração (manual, seção 4.4, RN-28): a
 * contratação diferente de "A definir", o papel de cada empresa e o valor por fonte de receita, com a soma igual ao
 * Valor da prospecção, sem tolerância.
 */
final class RequisitosDoComercial
{
    public const CONTRATACAO_DEFINIDA  = 'contratacao_definida';
    public const PAPEL_DE_CADA_EMPRESA = 'papel_de_cada_empresa';
    public const VALOR_POR_FONTE       = 'valor_por_fonte';

    /** Código => seção da ficha onde se preenche; o papel da empresa principal, na seção Empresa. */
    public const SECOES = [
        self::CONTRATACAO_DEFINIDA  => 'comercial',
        self::PAPEL_DE_CADA_EMPRESA => 'empresa',
        self::VALOR_POR_FONTE       => 'comercial',
    ];

    /**
     * @return  array<string, bool>  Código => cumprido; nenhum sem o Comercial na foto. A soma das fontes se compara
     *          com o Valor da Solução técnica; sem ele (a calcular), não confere.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        $comercial = $foto->comercial;
        $valor     = $foto->solucaoTecnica?->valor();

        if ($comercial === null) {
            return array_fill_keys(array_keys(self::SECOES), false);
        }

        return [
            self::CONTRATACAO_DEFINIDA  => $comercial->contratacaoDefinida(),
            self::PAPEL_DE_CADA_EMPRESA => $comercial->papeisDefinidos(),
            self::VALOR_POR_FONTE       => $valor !== null && $comercial->fontesIgualamOValor($valor),
        ];
    }
}
