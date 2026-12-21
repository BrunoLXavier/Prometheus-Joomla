<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

/**
 * O que saiu de uma tentativa do aviso do ticket (decisão 8B): para quantas das pessoas da Coordenação o e-mail não
 * saiu, entre as que estavam ativas nela. Com a Coordenação em zero, o aviso não saiu sem se saber para quantas
 * (ninguém ativo nela, ou a vez de mandar não veio), e a ficha diz só que será tentado de novo.
 */
final class EnvioDoTicket
{
    public function __construct(public readonly int $naoSaiu, public readonly int $coordenacao)
    {
    }

    public static function semSaberParaQuantos(): self
    {
        return new self(0, 0);
    }

    public function falhou(): bool
    {
        return $this->naoSaiu > 0 || $this->coordenacao === 0;
    }
}
