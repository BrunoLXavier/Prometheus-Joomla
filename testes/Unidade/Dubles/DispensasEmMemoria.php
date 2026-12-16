<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\PessoasDaDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\RepositorioDeDispensas;
use Prometheus\Component\Regras\Administrator\Dominio\Dispensa;
use Prometheus\Component\Regras\Administrator\Dominio\Encerramento;
use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;
use Prometheus\Component\Regras\Administrator\Dominio\SituacaoDaDispensa;

/**
 * Dublê das dispensas dos requisitos (RN-71, decisão 5B) e das pessoas que as concedem: os grupos de dispensa dos
 * requisitos, os membros de cada grupo e os administradores.
 */
final class DispensasEmMemoria implements RepositorioDeDispensas, PessoasDaDispensa
{
    /** @var array<int, int> Requisito ativo => grupo de dispensa (0: ninguém dispensa). */
    public array $grupos = [];

    /** @var array<int, list<int>> Grupo => usuários. */
    public array $membros = [];

    /** @var list<int> */
    public array $administradores = [];

    /** @var array<int, array{requisito: int, contexto: string, registro: int, por: int, motivo: string,
     *       situacao: SituacaoDaDispensa, encerramento: ?Encerramento}> */
    public array $gravadas = [];

    /** Se o próximo encerramento perde a corrida para outra pessoa. */
    public bool $encerradaNoMeio = false;

    public function grupoDoRequisito(int $requisitoId): ?int
    {
        return $this->grupos[$requisitoId] ?? null;
    }

    public function temAtiva(int $requisitoId, RegistroDispensado $registro): bool
    {
        foreach ($this->gravadas as $d) {
            if (
                $d['requisito'] === $requisitoId && $d['contexto'] === $registro->contexto
                && $d['registro'] === $registro->id && $d['situacao'] === SituacaoDaDispensa::Ativa
            ) {
                return true;
            }
        }

        return false;
    }

    public function conceder(PedidoDeDispensa $pedido, string $motivo, \DateTimeImmutable $quando): int
    {
        $id                  = \count($this->gravadas) + 1;
        $this->gravadas[$id] = [
            'requisito'    => $pedido->requisitoId,
            'contexto'     => $pedido->registro->contexto,
            'registro'     => $pedido->registro->id,
            'por'          => $pedido->usuarioId,
            'motivo'       => $motivo,
            'situacao'     => SituacaoDaDispensa::Ativa,
            'encerramento' => null,
        ];

        return $id;
    }

    public function porId(int $id): ?Dispensa
    {
        $d = $this->gravadas[$id] ?? null;

        return $d === null ? null : new Dispensa($id, $d['por'], $d['situacao']);
    }

    public function ativasDoRegistro(RegistroDispensado $registro): array
    {
        $ativas = [];

        foreach (array_keys($this->gravadas) as $id) {
            $d = $this->gravadas[$id];

            if (
                $d['contexto'] === $registro->contexto && $d['registro'] === $registro->id
                && $d['situacao'] === SituacaoDaDispensa::Ativa
            ) {
                $ativas[] = new Dispensa($id, $d['por'], $d['situacao']);
            }
        }

        return $ativas;
    }

    public function encerrar(int $dispensaId, Encerramento $encerramento): bool
    {
        $situacao = $this->gravadas[$dispensaId]['situacao'] ?? null;

        if ($this->encerradaNoMeio || $situacao !== SituacaoDaDispensa::Ativa) {
            return false;
        }

        $this->gravadas[$dispensaId]['situacao']     = SituacaoDaDispensa::Encerrada;
        $this->gravadas[$dispensaId]['encerramento'] = $encerramento;

        return true;
    }

    public function estaNoGrupo(int $usuarioId, int $grupoId): bool
    {
        return \in_array($usuarioId, $this->membros[$grupoId] ?? [], true);
    }

    public function ehAdministrador(int $usuarioId): bool
    {
        return \in_array($usuarioId, $this->administradores, true);
    }
}
