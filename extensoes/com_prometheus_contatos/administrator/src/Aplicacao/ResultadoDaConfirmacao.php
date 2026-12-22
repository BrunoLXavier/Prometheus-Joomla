<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

/**
 * O resultado da confirmação do pedido de privacidade. A recusa não diz o motivo: a página mostra a mesma mensagem para
 * todas, para não dizer se o e-mail tem pedido.
 */
final class ResultadoDaConfirmacao
{
    private function __construct(public readonly bool $confirmado, public readonly ?\DateTimeImmutable $liberaEm)
    {
    }

    public static function confirmado(): self
    {
        return new self(true, null);
    }

    public static function recusado(): self
    {
        return new self(false, null);
    }

    /**
     * @param   \DateTimeImmutable  $liberaEm  Quando a próxima tentativa cabe no limite (UTC).
     */
    public static function noLimite(\DateTimeImmutable $liberaEm): self
    {
        return new self(false, $liberaEm);
    }
}
