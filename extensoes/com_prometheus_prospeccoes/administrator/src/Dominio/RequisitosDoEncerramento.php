<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair da Triagem para Não aderente (RN-39, decisão 3C): com a decisão "Encaminhar ou
 * coexecutar", o encaminhamento registrado na justificativa da aderência.
 */
final class RequisitosDoEncerramento
{
    public const ENCAMINHAMENTO_NA_JUSTIFICATIVA = 'encaminhamento_na_justificativa';

    /** Código => seção da ficha onde se preenche. */
    public const SECOES = [
        self::ENCAMINHAMENTO_NA_JUSTIFICATIVA => 'triagem',
    ];

    /** Código => campo da seção que o cumpre (o "→ Ir" da recusa leva a ele na janela da seção). */
    public const CAMPOS = [
        self::ENCAMINHAMENTO_NA_JUSTIFICATIVA => 'justificativa_aderencia',
    ];

    /**
     * @return  array<string, bool>  Código => cumprido.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        return [
            self::ENCAMINHAMENTO_NA_JUSTIFICATIVA => $foto->decisao !== DecisaoDaCoordenacao::ENCAMINHAR
                || trim($foto->justificativa) !== '',
        ];
    }
}
