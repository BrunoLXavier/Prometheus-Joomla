<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Prometheus\Biblioteca\Joomla\Campo\ValoresDosDominios;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\ValoresAtivos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os domínios pelo serviço público da Configuração, com a conferência da biblioteca (código exato e ativo).
 */
final class ValoresAtivosJoomla implements ValoresAtivos
{
    public function ativo(string $dominio, string $codigo): bool
    {
        return ValoresDosDominios::ativo($dominio, $codigo);
    }
}
