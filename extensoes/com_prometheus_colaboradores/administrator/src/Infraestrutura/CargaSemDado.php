<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CargaDoColaborador;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A carga até a entrega 3 (especificação da entrega 2, "Fora"): sem prospecções nem projetos no sistema, não há o que
 * contar, e a tela mostra "—". A entrega 3 responde por evento, sem mudar este componente.
 */
final class CargaSemDado implements CargaDoColaborador
{
    public function prospeccoesConduzidas(int $colaboradorId): ?int
    {
        return null;
    }

    public function projetosEmExecucao(int $colaboradorId): ?int
    {
        return null;
    }
}
