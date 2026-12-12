<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ProspeccoesDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * A prospecção que ainda admite a delegação da condução: existe e não está encerrada.
 */
final class ProspeccaoAberta
{
    /**
     * @return  array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *                area: string, encerrada: bool}
     *
     * @throws  DelegacaoRecusada  INEXISTENTE ou ENCERRADA.
     */
    public static function de(ProspeccoesDaDelegacao $prospeccoes, int $id): array
    {
        $prospeccao = $prospeccoes->prospeccao($id) ?? throw new DelegacaoRecusada(DelegacaoRecusada::INEXISTENTE);

        if ($prospeccao['encerrada']) {
            throw new DelegacaoRecusada(DelegacaoRecusada::ENCERRADA);
        }

        return $prospeccao;
    }
}
