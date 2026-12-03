<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\DinheiroEmOutraMoedaEvent;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\ValoresForaDaMoedaBase;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Trava da RD-15: as cotações pelo serviço público do com_prometheus_configuracao e o dinheiro dos outros componentes
 * pelo evento onPrometheusDinheiroEmOutraMoeda (quem está abaixo não lê a tabela de quem está acima, ADR 0005).
 */
final class ValoresForaDaMoedaBaseJoomla implements ValoresForaDaMoedaBase
{
    private const CONFIGURACAO = 'com_prometheus_configuracao';

    public function existem(string $moedaBase): bool
    {
        $app          = Factory::getApplication();
        $configuracao = $app->bootComponent(self::CONFIGURACAO);

        if ($configuracao instanceof ConfiguracaoService && $configuracao->haCotacaoSalva()) {
            return true;
        }

        $evento = new DinheiroEmOutraMoedaEvent($moedaBase);
        $app->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->registros() !== [];
    }
}
