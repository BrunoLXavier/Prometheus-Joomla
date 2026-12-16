<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ProspeccoesDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * A prospecção que ainda admite a delegação: a condução, enquanto ela não se encerra; a execução, só na Aceita com a
 * passagem à execução completa (RN-30, decisão 4A).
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

    /**
     * @return  array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *                area: string, encerrada: bool}
     *
     * @throws  DelegacaoRecusada  INEXISTENTE, ENCERRADA (condução) ou PASSAGEM_INCOMPLETA (execução).
     */
    public static function doTipo(ProspeccoesDaDelegacao $prospeccoes, int $id, string $tipo): array
    {
        if ($tipo !== Delegacao::EXECUCAO) {
            return self::de($prospeccoes, $id);
        }

        $prospeccao = $prospeccoes->prospeccao($id) ?? throw new DelegacaoRecusada(DelegacaoRecusada::INEXISTENTE);
        self::conferirPassagem($prospeccoes, $id);

        return $prospeccao;
    }

    /**
     * A passagem à execução, perguntada às Prospecções (Aceita, data de assinatura, valor por fonte e receita por ano).
     *
     * @throws  DelegacaoRecusada  PASSAGEM_INCOMPLETA.
     */
    public static function conferirPassagem(ProspeccoesDaDelegacao $prospeccoes, int $id): void
    {
        if (!$prospeccoes->passagemCompleta($id)) {
            throw new DelegacaoRecusada(DelegacaoRecusada::PASSAGEM_INCOMPLETA, Delegacao::EXECUCAO);
        }
    }
}
