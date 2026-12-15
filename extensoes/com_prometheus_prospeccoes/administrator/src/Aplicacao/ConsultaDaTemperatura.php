<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ParametrosDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ReguaDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;

/**
 * A régua da temperatura (RN-70, D-28), montada num lugar só com os parâmetros que valem agora, e a consulta que a
 * tela faz com ela: os pontos de cada resposta gravada. Quem avalia (AvaliarTemperatura) e quem mostra a avaliação
 * leem a mesma régua.
 */
final class ConsultaDaTemperatura
{
    public function __construct(private readonly ParametrosDaTemperatura $parametros)
    {
    }

    /**
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA: parâmetro fora do formato ou sem vigência.
     */
    public function regua(): ReguaDaTemperatura
    {
        return ReguaDaTemperatura::dosParametros([
            'minimoQuente'       => $this->parametros->minimoQuente(),
            'fatorDeTempo'       => $this->parametros->fatorDeTempo(),
            'pontosDasRespostas' => $this->parametros->pontosDasRespostas(),
        ]);
    }

    /**
     * @param   array<string, string>  $respostas  Questão => código da resposta ('' sem resposta).
     *
     * @return  array<string, string>  Questão => pontos da resposta; vazio sem resposta, ou para todas se algum
     *          parâmetro está fora do formato.
     */
    public function pontosDasRespostas(array $respostas): array
    {
        $pontos = array_fill_keys(Temperatura::QUESTOES, '');

        try {
            $regua = $this->regua();
        } catch (ProspeccaoRecusada) {
            return $pontos;
        }

        foreach (Temperatura::QUESTOES as $questao) {
            $codigo = $respostas[$questao] ?? '';

            try {
                $pontos[$questao] = $codigo === '' ? '' : (string) $regua->pontos($codigo);
            } catch (ProspeccaoRecusada) {
                $pontos[$questao] = '';
            }
        }

        return $pontos;
    }
}
