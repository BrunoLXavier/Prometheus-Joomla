<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que a prospecção precisa para sair de Proposta em elaboração para Em avaliação (decisão 1A): o prazo, os bolsistas
 * previstos (zero vale), o potencial de propriedade intelectual (com a cláusula acordada, quando Sim) e o link do
 * registro nos sistemas corporativos.
 */
final class RequisitosDaProposta
{
    public const PRAZO_EM_MESES        = 'prazo_em_meses';
    public const BOLSISTAS_PREVISTOS   = 'bolsistas_previstos';
    public const POTENCIAL_DE_PI       = 'potencial_de_pi';
    public const REGISTRO_NOS_SISTEMAS = 'registro_nos_sistemas';

    /** Código => seção da ficha onde se preenche. */
    public const SECOES = [
        self::PRAZO_EM_MESES        => 'proposta',
        self::BOLSISTAS_PREVISTOS   => 'proposta',
        self::POTENCIAL_DE_PI       => 'proposta',
        self::REGISTRO_NOS_SISTEMAS => 'proposta',
    ];

    /**
     * @return  array<string, bool>  Código => cumprido; nenhum sem a Proposta na foto.
     */
    public static function cumpridos(FotoDaProspeccao $foto): array
    {
        $proposta = $foto->proposta;

        if ($proposta === null) {
            return array_fill_keys(array_keys(self::SECOES), false);
        }

        return [
            self::PRAZO_EM_MESES        => $proposta->prazoDefinido(),
            self::BOLSISTAS_PREVISTOS   => $proposta->bolsistasDefinidos(),
            self::POTENCIAL_DE_PI       => $proposta->propriedadeIntelectualDefinida(),
            self::REGISTRO_NOS_SISTEMAS => $proposta->registroNosSistemas(),
        ];
    }
}
