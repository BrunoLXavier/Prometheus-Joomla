<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ParametrosDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os parâmetros da temperatura (D-28), das Regras, com o valor que vale agora.
 */
final class ParametrosDaTemperaturaJoomla implements ParametrosDaTemperatura
{
    public const MINIMO_QUENTE = 'temperatura.minimo_quente';

    public const FATOR_TEMPO = 'temperatura.fator_tempo';

    public const PONTOS_RESPOSTA = 'temperatura.pontos_resposta';

    public function minimoQuente(): string
    {
        return $this->valor(self::MINIMO_QUENTE);
    }

    public function fatorDeTempo(): string
    {
        return $this->valor(self::FATOR_TEMPO);
    }

    public function pontosDasRespostas(): string
    {
        return $this->valor(self::PONTOS_RESPOSTA);
    }

    /**
     * @throws  ProspeccaoRecusada  REGUA_INVALIDA: sem as Regras ou sem vigência agora.
     */
    private function valor(string $codigo): string
    {
        $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

        try {
            return $regras instanceof RegrasService ? $regras->valor($codigo)
                : throw new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);
        } catch (\DomainException) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::REGUA_INVALIDA);
        }
    }
}
