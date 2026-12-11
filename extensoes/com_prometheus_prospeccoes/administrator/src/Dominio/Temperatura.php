<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * A temperatura da prospecção (RN-70, D-28): calculada pelas seis questões da avaliação, nunca escolhida. Cada
 * resposta vale os pontos que o parâmetro dá ao código dela; os pontos da avaliação são a soma × o fator de tempo
 * pelos dias de calendário, em America/Sao_Paulo, desde o registro da prospecção; Quente se alcançam o mínimo, senão
 * Fria. Sem as seis respostas, a temperatura fica vazia. Os códigos quente e fria são os valores protegidos do domínio
 * temperatura; q1 a q6, os do domínio criterio_temperatura.
 */
final class Temperatura
{
    public const QUENTE = 'quente';
    public const FRIA   = 'fria';

    /** As seis questões, na ordem do manual: os códigos protegidos do domínio das questões. */
    public const QUESTOES = ['q1', 'q2', 'q3', 'q4', 'q5', 'q6'];

    /** O domínio das questões. */
    public const DOMINIO_DAS_QUESTOES = 'criterio_temperatura';

    /** O domínio das respostas de uma questão é este prefixo com o código dela (resposta_temperatura_q1). */
    public const PREFIXO_DAS_RESPOSTAS = 'resposta_temperatura_';

    public const FUSO = 'America/Sao_Paulo';

    /**
     * @param   array<string, string|null>  $respostas  Questão => código da resposta; null sem resposta.
     *
     * @return  AvaliacaoDaTemperatura|null  null sem as seis respostas.
     *
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA: resposta sem pontos no parâmetro.
     */
    public static function avaliar(array $respostas, int $dias, ReguaDaTemperatura $regua): ?AvaliacaoDaTemperatura
    {
        $soma = 0;

        foreach (self::QUESTOES as $questao) {
            $resposta = $respostas[$questao] ?? null;

            if ($resposta === null || $resposta === '') {
                return null;
            }

            $soma += $regua->pontos($resposta);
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
