<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\AvisosDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\RepositorioDeDelegacoes;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * Dublê das delegações gravadas, com uma só aberta (pendente ou sugerida) por prospecção, como o índice do banco, e
 * dos avisos por e-mail (RF-DEL-008). Desfaz-se com a transação em memória.
 */
final class DelegacoesEmMemoria implements RepositorioDeDelegacoes, AvisosDaDelegacao, ParticipaDaTransacao
{
    /** @var array<int, array<string, mixed>> */
    public array $linhas = [];

    /** @var list<array{int, string, ?string, int}> Delegação, situação, motivo e quem respondeu. */
    public array $respostas = [];

    /** @var list<string> Os avisos, como "tipo:delegação". */
    public array $avisos = [];

    /** @var array<int, int> Pendentes de outras transações, que só a leitura travada vê. */
    public array $pendentesDeOutros = [];

    /** Se a leitura travada da aberta acha a linha mudada por outra transação. */
    public bool $simultanea = false;

    public function delegacao(int $id): ?array
    {
        return $this->linhas[$id] ?? null;
    }

    public function aberta(int $prospeccaoId, bool $travar = false, string $tipo = Delegacao::CONDUCAO): ?array
    {
        if ($travar && $this->simultanea) {
            throw new DelegacaoRecusada(DelegacaoRecusada::SIMULTANEA);
        }

        foreach ($this->linhas as $linha) {
            if (
                $linha['prospeccao_id'] === $prospeccaoId && $this->abre($linha['situacao'])
                && ($linha['tipo'] ?? Delegacao::CONDUCAO) === $tipo
            ) {
                return $linha;
            }
        }

        return null;
    }

    public function inserir(array $linha): int
    {
        $tipo = (string) ($linha['tipo'] ?? Delegacao::CONDUCAO);

        if ($this->abre($linha['situacao']) && $this->aberta((int) $linha['prospeccao_id'], false, $tipo) !== null) {
            throw new DelegacaoRecusada(DelegacaoRecusada::PENDENTE_EXISTENTE);
        }

        $id                = \count($this->linhas) + 1;
        $this->linhas[$id] = ['id' => $id] + $linha + ['colaborador_id' => 0];

        return $id;
    }

    public function mudarSituacao(int $id, string $de, string $para, int $colaboradorId = 0): bool
    {
        if (($this->linhas[$id]['situacao'] ?? null) !== $de) {
            return false;
        }

        $this->linhas[$id]['situacao'] = $para;

        if ($colaboradorId > 0) {
            $this->linhas[$id]['colaborador_id'] = $colaboradorId;
        }

        return true;
    }

    public function responder(int $delegacaoId, string $situacao, ?string $motivo, int $usuarioId): void
    {
        $this->respostas[] = [$delegacaoId, $situacao, $motivo, $usuarioId];
    }

    public function pendentesPara(
        array $colaboradorIds,
        bool $travar = false,
        ?string $tipo = Delegacao::CONDUCAO
    ): array {
        $pendentes = [];

        foreach ($this->linhas as $linha) {
            $colaborador = (int) $linha['colaborador_id'];

            $doTipo      = $tipo === null || ($linha['tipo'] ?? Delegacao::CONDUCAO) === $tipo;

            $pendente    = $linha['situacao'] === Delegacao::PENDENTE;

            if ($doTipo && $pendente && \in_array($colaborador, $colaboradorIds, true)) {
                $pendentes[$colaborador] = ($pendentes[$colaborador] ?? 0) + 1;
            }
        }

        foreach ($travar ? $this->pendentesDeOutros : [] as $colaborador => $quantas) {
            $pendentes[$colaborador] = ($pendentes[$colaborador] ?? 0) + $quantas;
        }

        return $pendentes;
    }

    public function recebida(int $delegacaoId): void
    {
        $this->avisos[] = 'recebida:' . $delegacaoId;
    }

    public function recusada(int $delegacaoId): void
    {
        $this->avisos[] = 'recusada:' . $delegacaoId;
    }

    public function cancelada(int $delegacaoId, int $usuarioId): void
    {
        $this->avisos[] = 'cancelada:' . $delegacaoId . ':' . $usuarioId;
    }

    public function canceladaAutomatica(int $delegacaoId): void
    {
        $this->avisos[] = 'automatica:' . $delegacaoId;
    }

    public function motivoAutomatico(string $motivo, string $dado = ''): string
    {
        return $motivo . ($dado === '' ? '' : ': ' . $dado);
    }

    public function estado(): array
    {
        return ['linhas' => $this->linhas, 'respostas' => $this->respostas];
    }

    public function restaurar(array $estado): void
    {
        $this->linhas    = $estado['linhas'];
        $this->respostas = $estado['respostas'];
    }

    private function abre(mixed $situacao): bool
    {
        return $situacao === Delegacao::PENDENTE || $situacao === Delegacao::SUGERIDA;
    }
}
