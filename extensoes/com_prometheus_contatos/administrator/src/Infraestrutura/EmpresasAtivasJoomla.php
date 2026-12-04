<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\EmpresasAtivas;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Pergunta ao serviço público do com_prometheus_empresas (ADR 0005); sem ele, nenhuma empresa conta como ativa.
 */
final class EmpresasAtivasJoomla implements EmpresasAtivas
{
    public function ativa(int $empresaId): bool
    {
        $empresas = Factory::getApplication()->bootComponent('com_prometheus_empresas');

        return $empresas instanceof EmpresasService && $empresas->ativa($empresaId);
    }
}
