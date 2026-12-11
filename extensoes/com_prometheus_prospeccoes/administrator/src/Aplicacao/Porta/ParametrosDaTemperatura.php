<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * Os parâmetros da avaliação de temperatura (D-28), com o valor que vale agora (RF-REG-005).
 */
interface ParametrosDaTemperatura
{
    /**
     * @return  string  O mínimo de pontos para Quente, decimal.
     */
    public function minimoQuente(): string;

    /**
     * @return  string  As faixas do fator de tempo ("60=1.0; 120=0.8; 180=0.6; 0.4").
     */
    public function fatorDeTempo(): string;

    /**
     * @return  string  Os pontos de cada resposta ("baixa=0; media=1; alta=2").
     */
    public function pontosDasRespostas(): string;
}
