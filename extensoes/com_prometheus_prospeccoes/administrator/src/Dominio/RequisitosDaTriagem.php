<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair da Triagem para a Apresentação (manual, seção 7.4; RN-26, RN-33, RN-60, C09).
 * O Líder com delegação aceita é conferido pela Delegação. A decisão da Coordenação só se cumpre com "Seguir com a
 * prospecção" (decisão 3C).
 */
final class RequisitosDaTriagem
{
    public const EMPRESA_PORTE_UF        = 'empresa_porte_uf';
    public const PONTO_FOCAL_DA_EMPRESA  = 'ponto_focal_da_empresa';
    public const QUESTIONARIO_RESPONDIDO = 'questionario_respondido';
    public const AREA_E_NATUREZA         = 'area_e_natureza';
    public const DECISAO_DA_COORDENACAO  = 'decisao_da_coordenacao';

    /** Código => seção da ficha onde se preenche. */
    public const SECOES = [
        self::EMPRESA_PORTE_UF        => 'empresa',
        self::PONTO_FOCAL_DA_EMPRESA  => 'pessoas',
        self::QUESTIONARIO_RESPONDIDO => 'qualificacao',
        self::AREA_E_NATUREZA         => 'qualificacao',
        self::DECISAO_DA_COORDENACAO  => 'triagem',
    ];

    /**
     * @return  array<string, bool>  Código => cumprido.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        $q = $foto->qualificacao;

        return [
            self::EMPRESA_PORTE_UF        => $foto->porte !== '' && $foto->uf !== '',
            self::PONTO_FOCAL_DA_EMPRESA  => array_filter(
                $foto->pessoas,
                fn (array $p) => $p['pontoFocal'] && $p['grupo'] === GrupoDaPessoa::EMPRESA_PARCEIROS
            ) !== [],
            self::QUESTIONARIO_RESPONDIDO => $q->resultado !== '',
            self::AREA_E_NATUREZA         => $q->area !== '' && $q->natureza !== '',
            self::DECISAO_DA_COORDENACAO  => !$q->pedeDecisao() || $q->decidida(),
        ];
    }
}
