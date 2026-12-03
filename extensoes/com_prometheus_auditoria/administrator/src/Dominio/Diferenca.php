<?php

namespace Prometheus\Component\Auditoria\Administrator\Dominio;

/**
 * Os campos que mudaram numa gravação, com o valor antes e depois (RD-12). Ficam de fora as colunas técnicas, que o
 * próprio evento já diz (quem e quando) ou que só marcam o check-out. Registro novo tem antes vazio; o que deixa de
 * existir, depois vazio.
 */
final class Diferenca
{
    private const TECNICOS = [
        'checked_out', 'checked_out_time', 'created', 'created_by', 'modified', 'modified_by', 'asset_id',
    ];

    /**
     * @param   array<string, mixed>  $antes   Campos que mudaram, como eram.
     * @param   array<string, mixed>  $depois  Os mesmos campos, como ficaram.
     */
    private function __construct(public readonly array $antes, public readonly array $depois)
    {
    }

    /**
     * @param   array<string, mixed>  $antes   O registro inteiro antes (vazio se é novo).
     * @param   array<string, mixed>  $depois  O registro inteiro depois (vazio se deixou de existir).
     */
    public static function entre(array $antes, array $depois): self
    {
        $campos = array_diff(array_unique(array_merge(array_keys($antes), array_keys($depois))), self::TECNICOS);
        $de     = [];
        $para   = [];

        foreach ($campos as $campo) {
            $valorAntes  = $antes[$campo] ?? null;
            $valorDepois = $depois[$campo] ?? null;

            if (self::texto($valorAntes) === self::texto($valorDepois)) {
                continue;
            }

            if ($antes !== []) {
                $de[$campo] = $valorAntes;
            }

            if ($depois !== []) {
                $para[$campo] = $valorDepois;
            }
        }

        return new self($de, $para);
    }

    public function vazia(): bool
    {
        return $this->antes === [] && $this->depois === [];
    }

    /**
     * O banco devolve número como texto e a tela grava inteiro: compara pelo texto; null é diferente de vazio.
     */
    private static function texto(mixed $valor): ?string
    {
        return match (true) {
            $valor === null    => null,
            \is_scalar($valor) => (string) $valor,
            default            => json_encode($valor, JSON_UNESCAPED_UNICODE) ?: '',
        };
    }
}
