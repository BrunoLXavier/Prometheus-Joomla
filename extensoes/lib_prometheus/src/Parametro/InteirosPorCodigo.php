<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Valor de parâmetro em inteiros por código (tipo por_codigo do com_prometheus_regras): "baixa=0; media=1; alta=2".
 * O código tem letras minúsculas, algarismos ou sublinhado (até 20) e não se repete; o inteiro vai de 0 a 99. O mesmo
 * formato vale para a conferência ao gravar a vigência e para quem lê o parâmetro.
 */
final class InteirosPorCodigo
{
    private const PARTE = '/^([a-z0-9_]{1,20})\s*=\s*(\d{1,2})$/';

    /**
     * @return  array<string, int>  Código => inteiro.
     *
     * @throws  \DomainException  Fora do formato ou com código repetido.
     */
    public static function doTexto(string $texto): array
    {
        $valores = [];

        foreach (array_map('trim', explode(';', trim($texto, " \t;"))) as $parte) {
            if (!preg_match(self::PARTE, $parte, $m) || isset($valores[$m[1]])) {
                throw new \DomainException('por_codigo');
            }

            $valores[$m[1]] = (int) $m[2];
        }

        return $valores;
    }
}
