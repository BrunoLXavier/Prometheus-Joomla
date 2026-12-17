<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ColaboradoresDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ProspeccoesDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\RegrasDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;

/**
 * Dublê do que a delegação pergunta às Prospecções, aos Colaboradores e às Regras: a prospecção, as cargas de
 * condução e de execução, a passagem, os colaboradores, as filas de condução e de execução (RF-DEL-005), os limites
 * (RN-34 e RN-35) e as decisões da fila esgotada.
 * Desfaz-se com a transação em memória.
 */
final class VizinhosDaDelegacaoEmMemoria implements
    ProspeccoesDaDelegacao,
    ColaboradoresDaDelegacao,
    RegrasDaDelegacao,
    ParticipaDaTransacao
{
    /** @var array<int, array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int,
     *       status: string, etapa: string, area: string, resultado: string, natureza: string, encerrada: bool,
     *       nomeDoStatus: string}> */
    public array $prospeccoes = [];

    /** @var array<int, int> Colaborador => prospecções que conduz. */
    public array $conducao = [];

    /** @var array<int, int> Colaborador => prospecções aceitas de que é o responsável pela execução. */
    public array $execucao = [];

    /** @var array<int, bool> Prospecção => passagem à execução completa. */
    public array $passagens = [];

    /** @var list<array{0: int, 1: int, 2: string}> Prospecção, colaborador e data (AAAA-MM-DD) gravados no aceite. */
    public array $responsaveis = [];

    /** @var array<int, array{id: int, nome: string, usuarioId: int, situacao: string, aptoConduzir: bool,
     *       aptoExecutar: bool, area: string}> */
    public array $colaboradores = [];

    /** @var array<string, list<int>> */
    public array $filas = [];

    public ?int $limite = 2;

    public ?int $limiteDeExecucao = 5;

    /** @var array<string, list<int>> A fila de execução de cada área. */
    public array $filasDeExecucao = [];

    /** @var list<string> */
    public array $decisoes = ['postergar', 'buscar_parceiro'];

    /**
     * @param   array<string, mixed>  $troca  Campos a trocar.
     */
    public function prospeccaoAberta(int $id, array $troca = []): void
    {
        /** @var array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
         *            etapa: string, area: string, resultado: string, natureza: string, encerrada: bool,
         *            nomeDoStatus: string} $prospeccao */
        $prospeccao              = $troca + [
            'id' => $id, 'codigo' => 'PROS-2026-0001', 'identificacao' => 'ACME-001/2026', 'empresaId' => 5,
            'liderId' => 30, 'status' => 'triagem', 'etapa' => 'triagem', 'area' => 'dados', 'resultado' => '',
            'natureza' => 'pdi', 'encerrada' => false, 'nomeDoStatus' => 'Triagem',
        ];
        $this->prospeccoes[$id] = $prospeccao;
    }

    public function colaboradorAtivo(int $id, string $area, int $usuarioId = 0, bool $apto = true): void
    {
        $this->colaboradores[$id] = ['id' => $id, 'nome' => 'Colaborador ' . $id, 'usuarioId' => $usuarioId,
            'situacao' => 'ativo', 'aptoConduzir' => $apto, 'aptoExecutar' => $apto, 'area' => $area];
    }

    public function prospeccao(int $id): ?array
    {
        return $this->prospeccoes[$id] ?? null;
    }

    public function trocarLider(int $id, int $colaboradorId): void
    {
        $this->prospeccoes[$id]['liderId'] = $colaboradorId;
    }

    public function cargaDeConducao(array $colaboradorIds): array
    {
        return array_intersect_key($this->conducao, array_flip($colaboradorIds));
    }

    public function cargaDeExecucao(array $colaboradorIds): array
    {
        return array_intersect_key($this->execucao, array_flip($colaboradorIds));
    }

    public function passagemCompleta(int $id): bool
    {
        return $this->passagens[$id] ?? false;
    }

    public function responsavelPelaExecucao(int $id): ?array
    {
        $ultimo = array_values(array_filter($this->responsaveis, fn (array $r) => $r[0] === $id));
        $ultimo = end($ultimo);

        return $ultimo === false ? null : ['colaboradorId' => $ultimo[1], 'data' => $ultimo[2]];
    }

    public function gravarResponsavelPelaExecucao(
        int $id,
        int $colaboradorId,
        \DateTimeImmutable $data,
        string $motivoDaTroca = ''
    ): void {
        $this->responsaveis[] = [$id, $colaboradorId, $data->format('Y-m-d')];
    }

    public function colaborador(int $id): ?array
    {
        return $this->colaboradores[$id] ?? null;
    }

    public function doUsuario(int $usuarioId): int
    {
        foreach ($this->colaboradores as $colaborador) {
            if ($usuarioId > 0 && $colaborador['usuarioId'] === $usuarioId) {
                return $colaborador['id'];
            }
        }

        return 0;
    }

    public function fila(string $area, string $tipo = Delegacao::CONDUCAO): array
    {
        return ($tipo === Delegacao::EXECUCAO ? $this->filasDeExecucao : $this->filas)[$area] ?? [];
    }

    public function designar(int $colaboradorId, string $area, string $tipo = Delegacao::CONDUCAO): void
    {
        $fila = array_values(array_diff($this->fila($area, $tipo), [$colaboradorId]));

        if ($tipo === Delegacao::EXECUCAO) {
            $this->filasDeExecucao[$area] = [...$fila, $colaboradorId];

            return;
        }

        $this->filas[$area] = [...$fila, $colaboradorId];
    }

    public function limite(string $tipo = Delegacao::CONDUCAO): ?int
    {
        return $tipo === Delegacao::EXECUCAO ? $this->limiteDeExecucao : $this->limite;
    }

    public function decisaoValida(string $codigo): bool
    {
        return \in_array($codigo, $this->decisoes, true);
    }

    public function estado(): array
    {
        return ['prospeccoes' => $this->prospeccoes, 'filas' => $this->filas];
    }

    public function restaurar(array $estado): void
    {
        $this->prospeccoes = $estado['prospeccoes'];
        $this->filas       = $estado['filas'];
    }
}
