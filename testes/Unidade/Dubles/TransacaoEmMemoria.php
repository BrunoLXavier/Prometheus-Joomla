<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Inativacao\Transacao;

/**
 * Dublê da transação: roda o trabalho e conta o que confirmou e o que desfez. O desfazer de verdade (o banco) fica
 * para os testes de integração.
 */
final class TransacaoEmMemoria implements Transacao
{
    public int $confirmadas = 0;

    public int $desfeitas = 0;

    public function executar(\Closure $trabalho): void
    {
        try {
            $trabalho();
            $this->confirmadas++;
        } catch (\Throwable $e) {
            $this->desfeitas++;

            throw $e;
        }
    }
}
