<?php

namespace Prometheus\Component\Demandas\Administrator\Dominio;

/**
 * O resultado do questionário a partir dos pontos das respostas (RF-DEM-009, RN-26, RN-33, RN-60): em cada dimensão
 * vence a maior soma; no empate, o primeiro na ordem do domínio; sem pontos, a dimensão fica sem resultado. As áreas
 * de apoio são as outras áreas com ao menos o mínimo de pontos do parâmetro questionario.minimo_apoio, na ordem do
 * domínio.
 */
final class ResultadoDoQuestionario
{
    /**
     * @param   list<string>  $areasDeApoio
     */
    private function __construct(
        public readonly string $aderencia,
        public readonly string $area,
        public readonly array $areasDeApoio,
        public readonly string $natureza
    ) {
    }

    /**
     * @param   list<Ponto>                   $pontos
     * @param   array<string, list<string>>   $ordens       Dimensão => códigos na ordem do domínio.
     * @param   int                           $minimoApoio
     */
    public static function calcular(array $pontos, array $ordens, int $minimoApoio): self
    {
        $areas = self::totais($pontos, Ponto::AREA, $ordens[Ponto::AREA] ?? []);
        $area  = self::vencedor($areas);

        return new self(
            self::vencedor(self::totais($pontos, Ponto::ADERENCIA, $ordens[Ponto::ADERENCIA] ?? [])),
            $area,
            array_keys(array_filter(
                $areas,
                fn (int $soma, string $codigo) => $codigo !== $area && $soma >= $minimoApoio,
                ARRAY_FILTER_USE_BOTH
            )),
            self::vencedor(self::totais($pontos, Ponto::NATUREZA, $ordens[Ponto::NATUREZA] ?? []))
        );
    }

    /**
     * @return  array{resultado_aderencia: string, area: string, areas_apoio: list<string>, natureza: string}
     */
    public function paraProspeccao(): array
    {
        return [
            'resultado_aderencia' => $this->aderencia,
            'area'                => $this->area,
            'areas_apoio'         => $this->areasDeApoio,
            'natureza'            => $this->natureza,
        ];
    }

    /**
     * @param   list<Ponto>   $pontos
     * @param   list<string>  $ordem
     *
     * @return  array<string, int>  Resultado => soma, só os com soma positiva, na ordem do domínio (o que não está nela
     *          vai depois, por código).
     */
    private static function totais(array $pontos, string $dimensao, array $ordem): array
    {
        $somas = [];

        foreach ($pontos as $ponto) {
            if ($ponto->dimensao === $dimensao) {
                $somas[$ponto->resultado] = ($somas[$ponto->resultado] ?? 0) + $ponto->pontos;
            }
        }

        $somas    = array_filter($somas, fn (int $soma) => $soma > 0);
        $posicao  = fn (string $r) => array_search($r, $ordem, true);
        uksort($somas, function (string|int $a, string|int $b) use ($posicao, $ordem): int {
            $pa = $posicao((string) $a);
            $pb = $posicao((string) $b);

            $fim = \count($ordem);

            return [$pa === false ? $fim : $pa, (string) $a] <=> [$pb === false ? $fim : $pb, (string) $b];
        });

        return array_combine(array_map('strval', array_keys($somas)), array_values($somas));
    }

    /**
     * @param   array<string, int>  $somas  Na ordem do domínio.
     */
    private static function vencedor(array $somas): string
    {
        $melhor = '';
        $maior  = 0;

        foreach ($somas as $resultado => $soma) {
            if ($soma > $maior) {
                $melhor = $resultado;
                $maior  = $soma;
            }
        }

        return $melhor;
    }
}
