<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Prometheus\Biblioteca\Evento\DinheiroEmOutraMoedaEvent;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Regras\Administrator\Aplicacao\CadastroIndisponivel;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\CadastroDeMoedas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As moedas e as cotações pelo serviço público do com_prometheus_configuracao, e o dinheiro dos outros componentes
 * pelo evento onPrometheusDinheiroEmOutraMoeda, que só a ponte da ficha entrega (quem está abaixo não lê a tabela de
 * quem está acima, ADR 0005). Sem o componente ligado ou sem a ponte, ninguém responde: lança CadastroIndisponivel.
 */
final class CadastroDeMoedasJoomla implements CadastroDeMoedas
{
    private const CONFIGURACAO = 'com_prometheus_configuracao';

    public function casasDaAtiva(string $codigo): ?int
    {
        foreach ($this->configuracao()->moedasAtivas() as $moeda) {
            if ($moeda->codigoIso === $codigo) {
                return $moeda->casas;
            }
        }

        return null;
    }

    public function casas(string $codigo): ?int
    {
        $configuracao = $this->configuracao();

        try {
            return $configuracao->moeda($codigo)->casas;
        } catch (\DomainException) {
            return null;
        }
    }

    public function haValoresForaDaBase(string $moedaBase): bool
    {
        $configuracao = $this->configuracao();

        if (!PluginHelper::isEnabled('system', 'prometheusficha')) {
            throw new CadastroIndisponivel();
        }

        if ($configuracao->haCotacaoSalva()) {
            return true;
        }

        $evento = new DinheiroEmOutraMoedaEvent($moedaBase);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return $evento->registros() !== [];
    }

    private function configuracao(): ConfiguracaoService
    {
        try {
            $configuracao = ComponentHelper::isEnabled(self::CONFIGURACAO)
                ? Factory::getApplication()->bootComponent(self::CONFIGURACAO)
                : null;
        } catch (\Throwable) {
            $configuracao = null;
        }

        return $configuracao instanceof ConfiguracaoService ? $configuracao : throw new CadastroIndisponivel();
    }
}
