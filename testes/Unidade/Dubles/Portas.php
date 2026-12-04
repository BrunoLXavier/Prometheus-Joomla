<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Inativacao\PortasComuns;

/**
 * As portas comuns dos casos de uso (bloqueio, auditoria e transação) em memória, para um contexto.
 */
final class Portas
{
    public readonly BloqueioEmMemoria $bloqueio;

    public readonly AuditoriaEmMemoria $auditoria;

    public readonly TransacaoEmMemoria $transacao;

    public readonly PortasComuns $comuns;

    public function __construct(public readonly string $contexto)
    {
        $this->bloqueio  = new BloqueioEmMemoria();
        $this->auditoria = new AuditoriaEmMemoria();
        $this->transacao = new TransacaoEmMemoria();
        $this->comuns    = new PortasComuns($this->bloqueio, $this->auditoria, $this->transacao, $contexto);
    }

    public function abrir(int $id, int $usuarioId): void
    {
        $this->bloqueio->abrir($this->contexto, $id, new Posse($usuarioId, new \DateTimeImmutable(), null));
    }
}
