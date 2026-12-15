<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * Os valores protegidos do domínio decisao_coordenacao (RN-60, decisão 3C): só "Seguir com a prospecção" libera a
 * Apresentação; os outros dois encerram a prospecção como Não aderente.
 */
final class DecisaoDaCoordenacao
{
    public const SEGUIR     = 'seguir_com_a_prospeccao';
    public const FORA       = 'fora_do_perfil';
    public const ENCAMINHAR = 'encaminhar_ou_coexecutar';

    /** Os códigos de que o código depende, na ordem do domínio. */
    public const CODIGOS = [self::SEGUIR, self::FORA, self::ENCAMINHAR];

    /** O status final a que a decisão que encerra leva. */
    public const STATUS_DO_ENCERRAMENTO = Etapas::NAO_ADERENTE;

    public static function encerra(string $decisao): bool
    {
        return $decisao === self::FORA || $decisao === self::ENCAMINHAR;
    }
}
