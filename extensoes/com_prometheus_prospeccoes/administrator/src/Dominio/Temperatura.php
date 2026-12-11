<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * A temperatura da prospecção (RN-70, D-28): calculada pelas seis questões da avaliação, nunca escolhida. Cada
 * resposta vale 0, 1 ou 2 pontos; os pontos são a soma (0 a 12) × o fator de tempo pelos dias de calendário, em
 * America/Sao_Paulo, desde o registro da prospecção; Quente se alcançam o mínimo, senão Fria. Sem as seis respostas,
 * a temperatura fica vazia. Os códigos quente e fria são os valores protegidos do domínio temperatura.
 */
final class Temperatura
{
    public const QUENTE = 'quente';
    public const FRIA   = 'fria';

    /** As seis questões, na ordem do manual. */
    public const QUESTOES = ['q1', 'q2', 'q3', 'q4', 'q5', 'q6'];

    /** Os pontos de uma resposta. */
    public const PONTOS = [0, 1, 2];

    public const FUSO = 'America/Sao_Paulo';

    /**
     * @param   array<string, int|null>  $respostas  Questão => pontos; null sem resposta.
     *
     * @return  AvaliacaoDaTemperatura|null  null sem as seis respostas.
     */
    public static function avaliar(array $respostas, int $dias, ReguaDaTemperatura $regua): ?AvaliacaoDaTemperatura
    {
        $soma = 0;

        foreach (self::QUESTOES as $questao) {
            $pontos = $respostas[$questao] ?? null;

            if (!\in_array($pontos, self::PONTOS, true)) {
                return null;
            }

            $soma += $pontos;
        }

        $fator = $regua->fator($dias);

        return new AvaliacaoDaTemperatura($soma, $fator, bcmul((string) $soma, $fator, 3), $regua->minimoQuente);
    }

    /**
     * @param   string  $abertura  O dia do registro (AAAA-MM-DD).
     *
     * @return  int  Dias de calendário, em America/Sao_Paulo, do registro até agora; nunca negativo.
     */
    public static function dias(string $abertura, \DateTimeImmutable $agora): int
    {
        $fuso  = new \DateTimeZone(self::FUSO);
        $desde = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($abertura, 0, 10), $fuso);
        $hoje  = new \DateTimeImmutable($agora->setTimezone($fuso)->format('Y-m-d'), $fuso);

        return $desde === false || $desde > $hoje ? 0 : (int) $desde->diff($hoje)->days;
    }
}
