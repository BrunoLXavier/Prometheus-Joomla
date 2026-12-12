<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * A delegação que só quem a recebeu responde (RF-DEL-008): a conta ligada ao colaborador designado. A permissão de
 * responder abre a ação; a identidade a fecha.
 */
final class DelegacaoDoDesignado
{
    /**
     * @return  array<string, mixed>  A delegação.
     *
     * @throws  DelegacaoRecusada  INEXISTENTE ou NAO_E_O_DESIGNADO.
     */
    public static function de(PortasDaDelegacao $portas, int $id, int $usuarioId): array
    {
        $linha = $portas->delegacoes->delegacao($id);

        if ($linha === null || $linha['origem'] !== Delegacao::DELEGADA || (int) $linha['colaborador_id'] <= 0) {
            throw new DelegacaoRecusada(DelegacaoRecusada::INEXISTENTE);
        }

        $designado = $portas->vizinhos->colaboradores->colaborador((int) $linha['colaborador_id']);

        if ($designado === null || $designado['usuarioId'] !== $usuarioId || $usuarioId <= 0) {
            throw new DelegacaoRecusada(DelegacaoRecusada::NAO_E_O_DESIGNADO);
        }

        return $linha;
    }
}
