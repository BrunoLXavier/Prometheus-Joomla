<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Quem foi movido numa reordenação: o menor grupo que, tirado da fila e posto de volta, leva da ordem antiga à nova.
 * Os outros mantêm a ordem relativa entre si (a maior subsequência crescente das posições antigas). Mover a 1ª para a
 * 3ª move só ela, embora as duas de baixo subam uma posição.
 */
final class OrdemMinima
{
    /**
     * @param   list<int>  $antigas  A posição antiga (a partir de 0) de cada um, na ordem nova.
     *
     * @return  list<int>  Os índices, na ordem nova, de quem foi movido.
     */
    public static function movidos(array $antigas): array
    {
        $ficam = self::maiorCrescente($antigas);

        return array_values(array_diff(array_keys($antigas), $ficam));
    }

    /**
     * @param   list<int>  $valores  Sem repetidos.
     *
     * @return  list<int>  Os índices de uma maior subsequência crescente.
     */
    private static function maiorCrescente(array $valores): array
    {
        $tamanho  = [];
        $anterior = [];
        $melhor   = -1;

        foreach ($valores as $i => $valor) {
            $tamanho[$i]  = 1;
            $anterior[$i] = -1;

            for ($j = 0; $j < $i; $j++) {
                if ($valores[$j] < $valor && $tamanho[$j] + 1 > $tamanho[$i]) {
                    $tamanho[$i]  = $tamanho[$j] + 1;
                    $anterior[$i] = $j;
                }
            }

            $melhor = $melhor < 0 || $tamanho[$i] > $tamanho[$melhor] ? $i : $melhor;
        }

        $indices = [];

        for ($i = $melhor; $i >= 0; $i = $anterior[$i]) {
            $indices[] = $i;
        }

        return array_reverse($indices);
    }
}
