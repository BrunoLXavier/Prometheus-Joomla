<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\FilasDasAreas;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PosicaoNaFila;

/**
 * Dublê das filas das áreas (RN-37): cria a fila na primeira consulta e sobe a versão a cada gravação, recusando a
 * gravação feita sobre versão antiga, como a tabela.
 */
final class FilasEmMemoria implements FilasDasAreas, ParticipaDaTransacao
{
    /** @var array<int, Fila> */
    public array $filas = [];

    public int $gravacoes = 0;

    public function fila(ChaveDaFila $chave): Fila
    {
        return $this->existente($chave) ?? $this->criar($chave, []);
    }

    /**
     * @param   list<PosicaoNaFila>  $posicoes
     */
    public function criar(ChaveDaFila $chave, array $posicoes, int $versao = 0): Fila
    {
        $id               = \count($this->filas) + 1;
        $this->filas[$id] = new Fila($id, $chave, $versao, $posicoes);

        return $this->filas[$id];
    }

    public function existente(ChaveDaFila $chave): ?Fila
    {
        foreach ($this->filas as $fila) {
            if ($fila->chave->texto() === $chave->texto()) {
                return $fila;
            }
        }

        return null;
    }

    public function porId(int $id): Fila
    {
        return $this->filas[$id] ?? throw new FilaRecusada(FilaRecusada::FILA_INEXISTENTE);
    }

    public function filasDe(int $colaboradorId): array
    {
        $chaves = [];

        foreach ($this->filas as $fila) {
            if ($fila->posicaoDe($colaboradorId) !== null) {
                $chaves[$fila->chave->texto()] = $fila->chave;
            }
        }

        return $chaves;
    }

    public function gravar(Fila $fila): void
    {
        if ($this->porId($fila->id)->versao !== $fila->versao) {
            throw new FilaRecusada(FilaRecusada::VERSAO_DESATUALIZADA);
        }

        $this->filas[$fila->id] = new Fila($fila->id, $fila->chave, $fila->versao + 1, $fila->posicoes);
        $this->gravacoes++;
    }

    /**
     * @return  list<int>
     */
    public function membros(string $chave): array
    {
        foreach ($this->filas as $fila) {
            if ($fila->chave->texto() === $chave) {
                return $fila->membros();
            }
        }

        return [];
    }

    public function estado(): array
    {
        return ['filas' => $this->filas, 'gravacoes' => $this->gravacoes];
    }

    public function restaurar(array $estado): void
    {
        $this->filas     = $estado['filas'];
        $this->gravacoes = $estado['gravacoes'];
    }
}
