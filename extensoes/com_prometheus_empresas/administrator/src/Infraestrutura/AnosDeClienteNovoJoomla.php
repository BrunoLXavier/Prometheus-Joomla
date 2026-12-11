<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\AnosDeClienteNovo;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ParametroSemVigencia;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O parâmetro cliente.anos_cliente_novo (RN-25), lido do serviço público das Regras (RF-REG-005).
 */
final class AnosDeClienteNovoJoomla implements AnosDeClienteNovo
{
    public const PARAMETRO = 'cliente.anos_cliente_novo';

    /**
     * @throws  ParametroSemVigencia  Sem as Regras, ou parâmetro sem vigência.
     */
    public function anos(): int
    {
        $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

        if (!$regras instanceof RegrasService) {
            throw new ParametroSemVigencia(self::PARAMETRO);
        }

        try {
            return (int) $regras->valor(self::PARAMETRO);
        } catch (\DomainException $e) {
            throw new ParametroSemVigencia(self::PARAMETRO, 0, $e);
        }
    }
}
