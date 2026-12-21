<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

/**
 * O que saiu de uma tentativa do aviso do ticket (decisão 8B): para quantas das pessoas da Coordenação o e-mail não
 * saiu, entre as que estavam ativas nela.
 */
final class EnvioDoTicket
{
    public function __construct(public readonly int $naoSaiu, public readonly int $coordenacao)
    {
    }

    public function falhou(): bool
    {
        return $this->naoSaiu > 0 || $this->coordenacao === 0;
    }
}
