<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Valor de parâmetro em número com limites (tipo limitado do com_prometheus_regras): decimal com ponto (a tela o
 * converte do idioma), de 0 a 99999.999, com até três casas, o que a coluna da pontuação guarda. O mesmo formato vale
 * para a conferência ao gravar a vigência e para quem lê o parâmetro.
 */
final class NumeroLimitado
{
    private const FORMATO = '/^\d{1,5}(?:\.\d{1,3})?$/';

    /**
     * @return  string  O número, com ponto.
     *
     * @throws  \DomainException  Fora do formato ou dos limites.
     */
    public static function doTexto(string $texto): string
    {
        $valor = trim($texto);

        return preg_match(self::FORMATO, $valor) === 1 ? $valor : throw new \DomainException('limitado');
    }
}
