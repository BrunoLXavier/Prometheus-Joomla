<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair da Apresentação para Demanda(s) Identificada(s) (manual, seção 7.4) e que se lê
 * dos campos da ficha: o Líder designado e a temperatura calculada. A apresentação registrada e os links da pasta e
 * do canal vêm com o registro da apresentação.
 */
final class RequisitosDaApresentacao
{
    public const LIDER_DESIGNADO       = 'lider_designado';
    public const TEMPERATURA_CALCULADA = 'temperatura_calculada';

    /** Código => seção da ficha onde se preenche. */
    public const SECOES = [
        self::LIDER_DESIGNADO       => 'pessoas',
        self::TEMPERATURA_CALCULADA => 'enquadramento',
    ];

    /**
     * @return  array<string, bool>  Código => cumprido.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        return [
            self::LIDER_DESIGNADO       => $foto->liderId > 0,
            self::TEMPERATURA_CALCULADA => $foto->temperatura !== '',
        ];
    }
}
