<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\AvisoDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\TrilhaDaConfirmacao;

/**
 * Dublê da trilha e do aviso da confirmação do pedido de privacidade.
 */
final class EfeitosEmMemoria implements TrilhaDaConfirmacao, AvisoDaConfirmacao, ParticipaDaTransacao
{
    /** @var list<array{int, int}> Pedido e usuário de cada linha da trilha. */
    public array $trilha = [];

    /** @var list<int> */
    public array $avisos = [];

    /** A trilha falha, como o banco. */
    public bool $trilhaFalha = false;

    public function registrar(int $pedidoId, int $usuarioId): void
    {
        if ($this->trilhaFalha) {
            throw new \RuntimeException('trilha');
        }

        $this->trilha[] = [$pedidoId, $usuarioId];
    }

    public function avisar(int $pedidoId): void
    {
        $this->avisos[] = $pedidoId;
    }

    public function estado(): array
    {
        return ['trilha' => $this->trilha];
    }

    public function restaurar(array $estado): void
    {
        $this->trilha = $estado['trilha'];
    }
}
