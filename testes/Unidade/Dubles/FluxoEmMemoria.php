<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\DispensasDaEtapa;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FluxoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RegistroDeFalhas;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Transicao;

/**
 * Dublê do fluxo da prospecção no com_workflow (RN-71 a RN-73), das dispensas da etapa e do registro de falhas:
 * a transição feita muda o status no dublê das prospecções; os requisitos se fingem por $recusar.
 */
final class FluxoEmMemoria implements FluxoDaProspeccao, DispensasDaEtapa, RegistroDeFalhas
{
    /** @var array<int, Transicao> */
    public array $transicoes = [];

    /** @var list<int> Transições negadas à pessoa (core.execute.transition). */
    public array $negadas = [];

    /** Se os requisitos recusam a transição. */
    public bool $recusar = false;

    /** @var list<int> */
    public array $iniciadas = [];

    /** @var list<array{int, int}> Prospecção e transição executadas. */
    public array $executadas = [];

    /** @var list<int> Prospecções que tiveram as dispensas encerradas. */
    public array $dispensasEncerradas = [];

    /** @var list<string> */
    public array $falhas = [];

    public function __construct(private readonly ProspeccoesEmMemoria $prospeccoes)
    {
    }

    public function iniciar(int $id): void
    {
        $this->iniciadas[] = $id;
    }

    public function transicao(int $transicaoId): ?Transicao
    {
        return $this->transicoes[$transicaoId] ?? null;
    }

    public function excecaoPara(string $status): ?int
    {
        foreach ($this->transicoes as $t) {
            if ($t->excecao && $t->para === $status) {
                return $t->id;
            }
        }

        return null;
    }

    public function transicaoDoQuadro(string $de, string $para): ?int
    {
        foreach ($this->transicoes as $t) {
            if (!$t->excecao && $t->de === $de && $t->para === $para) {
                return $t->id;
            }
        }

        return null;
    }

    public function podeExecutar(int $transicaoId, int $usuarioId): bool
    {
        return !\in_array($transicaoId, $this->negadas, true);
    }

    public function executar(int $id, int $transicaoId): bool
    {
        if ($this->recusar) {
            return false;
        }

        $this->executadas[]             = [$id, $transicaoId];
        $this->prospeccoes->status[$id] = $this->transicoes[$transicaoId]->para;

        return true;
    }

    public function encerrar(int $prospeccaoId): void
    {
        $this->dispensasEncerradas[] = $prospeccaoId;
    }

    public function registrar(string $mensagem): void
    {
        $this->falhas[] = $mensagem;
    }
}
