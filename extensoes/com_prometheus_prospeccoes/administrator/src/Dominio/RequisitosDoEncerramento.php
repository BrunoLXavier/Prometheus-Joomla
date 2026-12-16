<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair para um status final sem conversão: em toda saída para Recusada, Desistência
 * ou Não aderente, também na transição fora do quadro, a causa principal e a data da decisão (RN-21, decisão 3A), que
 * a janela de encerramento, a da Triagem e a da transição fora do quadro gravam junto com a mudança; da Triagem para
 * Não aderente, com a decisão "Encaminhar ou coexecutar", também o encaminhamento registrado na justificativa da
 * aderência (RN-39, decisão 3C).
 */
final class RequisitosDoEncerramento
{
    public const ENCAMINHAMENTO_NA_JUSTIFICATIVA = 'encaminhamento_na_justificativa';
    public const CAUSA_PRINCIPAL                 = 'causa_principal';

    /** Código => seção da ficha onde se preenche. */
    public const SECOES = [
        self::ENCAMINHAMENTO_NA_JUSTIFICATIVA => 'triagem',
        self::CAUSA_PRINCIPAL                 => 'encerramento',
    ];

    /** Os requisitos de toda saída sem conversão; a data é a mesma do aceite (a coluna serve às duas janelas). */
    public const DA_SAIDA_SEM_CONVERSAO = [self::CAUSA_PRINCIPAL, RequisitosDoAceite::DATA_DA_DECISAO];

    /** Código => campo da janela que o cumpre (o "→ Ir" da recusa leva a ele na janela de onde veio a gravação). */
    public const CAMPOS = [
        self::ENCAMINHAMENTO_NA_JUSTIFICATIVA => 'justificativa_aderencia',
        self::CAUSA_PRINCIPAL                 => 'causa_nao_conversao',
    ];

    /**
     * @return  array<string, bool>  Código => cumprido.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        return [
            self::ENCAMINHAMENTO_NA_JUSTIFICATIVA => $foto->decisao !== DecisaoDaCoordenacao::ENCAMINHAR
                || trim($foto->justificativa) !== '',
            self::CAUSA_PRINCIPAL                 => $foto->encerramento?->temCausa() ?? false,
        ];
    }
}
