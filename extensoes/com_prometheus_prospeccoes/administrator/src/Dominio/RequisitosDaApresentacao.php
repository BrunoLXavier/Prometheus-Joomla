<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair da Apresentação para Demanda(s) Identificada(s) (manual, seção 7.4): a
 * apresentação ou visita registrada (C16), o resumo enviado à empresa (decisão 4C), os links da pasta e do canal
 * (C15), o Líder designado e a temperatura calculada.
 */
final class RequisitosDaApresentacao
{
    public const APRESENTACAO_REGISTRADA = 'apresentacao_registrada';
    public const RESUMO_A_EMPRESA        = 'resumo_a_empresa';
    public const PASTA_E_CANAL           = 'pasta_e_canal';
    public const LIDER_DESIGNADO         = 'lider_designado';
    public const TEMPERATURA_CALCULADA   = 'temperatura_calculada';

    /** Código => seção da ficha onde se preenche; o Líder (lider) se escolhe pela delegação. */
    public const SECOES = [
        self::APRESENTACAO_REGISTRADA => 'apresentacao',
        self::RESUMO_A_EMPRESA        => 'apresentacao',
        self::PASTA_E_CANAL           => 'pasta',
        self::LIDER_DESIGNADO         => 'lider',
        self::TEMPERATURA_CALCULADA   => 'temperatura',
    ];

    /**
     * @return  array<string, bool>  Código => cumprido.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        return [
            self::APRESENTACAO_REGISTRADA => $foto->apresentacao->completo(),
            self::RESUMO_A_EMPRESA        => $foto->apresentacao->resumo !== '',
            self::PASTA_E_CANAL           => $foto->pastaECanal,
            self::LIDER_DESIGNADO         => $foto->liderId > 0,
            self::TEMPERATURA_CALCULADA   => $foto->temperatura !== '',
        ];
    }
}
