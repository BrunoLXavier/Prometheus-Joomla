<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\DispensasDaEtapa;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O encerramento das dispensas pelo serviço das Regras, dentro da transação da transição. Sem as Regras não há
 * dispensa a encerrar (e o plg_workflow_prometheus nem deixa a transição passar).
 */
final class DispensasJoomla implements DispensasDaEtapa
{
    private const OPCAO = 'com_prometheus_regras';

    public function encerrar(int $prospeccaoId): void
    {
        if (!ComponentHelper::isEnabled(self::OPCAO)) {
            return;
        }

        $regras = Factory::getApplication()->bootComponent(self::OPCAO);

        if ($regras instanceof RegrasService) {
            $regras->encerrarDaEtapa(Contexto::PROSPECCOES_PROSPECCAO, $prospeccaoId);
        }
    }
}
