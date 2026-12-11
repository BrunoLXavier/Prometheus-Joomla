<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * Os dois códigos da prospecção (RN-04, C01): o interno PROS-AAAA-NNNN, pelo sequencial do ano de abertura, e a
 * identificação exibida SIGLA-NNN/AAAA, pelo número da raiz do CNPJ no ano, com a sigla atual da raiz.
 */
final class Identificacao
{
    /**
     * @throws  \InvalidArgumentException  Ano ou sequencial fora do formato.
     */
    public static function codigo(int $ano, int $sequencial): string
    {
        if ($ano < 1000 || $ano > 9999 || $sequencial < 1 || $sequencial > 9999) {
            throw new \InvalidArgumentException('codigo');
        }

        return \sprintf('PROS-%04d-%04d', $ano, $sequencial);
    }

    /**
     * @return  string  SIGLA-NNN/AAAA; sem sigla na raiz, só NNN/AAAA.
     */
    public static function exibida(string $sigla, int $numero, int $ano): string
    {
        $resto = \sprintf('%03d/%04d', $numero, $ano);

        return $sigla === '' ? $resto : $sigla . '-' . $resto;
    }
}
