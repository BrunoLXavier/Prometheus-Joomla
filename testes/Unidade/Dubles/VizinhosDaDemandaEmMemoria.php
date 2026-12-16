<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\ColaboradoresDaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\ProspeccoesDaDemanda;

/**
 * Dublê do que as demandas pedem às Prospecções e aos Colaboradores (RF-PRO-001, RN-02). Desfaz-se com a transação
 * em memória.
 */
final class VizinhosDaDemandaEmMemoria implements ProspeccoesDaDemanda, ColaboradoresDaDemanda, ParticipaDaTransacao
{
    /** @var array<int, array<string, mixed>> Prospecção => o que se gravou nela. */
    public array $prospeccoes = [];

    /** @var array<int, string> Prospecção => status. */
    public array $status = [];

    /** @var array<int, array<string, mixed>> Prospecção => a qualificação recebida. */
    public array $qualificacoes = [];

    /** @var array<int, int> Conta de acesso => colaborador ativo. */
    public array $colaboradorDaConta = [];

    /** @var list<int> Colaboradores ativos e aptos a conduzir. */
    public array $aptos = [];

    /** @var list<array{int, int}> Empresa e prospecção anterior válidas. */
    public array $anteriores = [];

    public function criar(array $dados): int
    {
        $id                     = 100 + \count($this->prospeccoes) + 1;
        $this->prospeccoes[$id] = $dados;
        $this->status[$id]      = 'triagem';

        return $id;
    }

    public function qualificar(int $id, array $resultado): void
    {
        $this->qualificacoes[$id] = $resultado;
    }

    public function status(int $id): ?string
    {
        return $this->status[$id] ?? null;
    }

    public function anteriorValida(int $empresaId, int $anteriorId): bool
    {
        return \in_array([$empresaId, $anteriorId], $this->anteriores, true);
    }

    public function ativoDoUsuario(int $usuarioId): int
    {
        return $this->colaboradorDaConta[$usuarioId] ?? 0;
    }

    public function aptoAConduzir(int $colaboradorId): bool
    {
        return \in_array($colaboradorId, $this->aptos, true);
    }

    public function estado(): array
    {
        return [
            'prospeccoes'   => $this->prospeccoes,
            'status'        => $this->status,
            'qualificacoes' => $this->qualificacoes,
        ];
    }

    public function restaurar(array $estado): void
    {
        $this->prospeccoes   = $estado['prospeccoes'];
        $this->status        = $estado['status'];
        $this->qualificacoes = $estado['qualificacoes'];
    }
}
