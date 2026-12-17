<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\EmpresasDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\LigacoesDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ParametrosDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\PessoasAtivas;

/**
 * Dublê do que a prospecção pergunta a outros componentes (as empresas, as pessoas ativas e os parâmetros da
 * temperatura) e das pessoas e empresas ligadas a ela (C02, C10).
 */
final class VizinhosDaProspeccaoEmMemoria implements
    EmpresasDaProspeccao,
    PessoasAtivas,
    ParametrosDaTemperatura,
    LigacoesDaProspeccao
{
    /** @var array<int, array{raiz: string, ativa: bool}> */
    public array $empresas = [];

    /** @var list<int> */
    public array $colaboradoresAtivos = [];

    /** @var list<int> */
    public array $contatosAtivos = [];

    public string $minimo = '10';

    public string $faixas = '60=1.0; 120=0.8; 0.5';

    public string $pontosDasRespostas = 'baixa=0; media=1; alta=2';

    /** @var array<int, array{empresa: int, lider: int, agente: int}> */
    public array $cabecas = [];

    /** @var array<int, list<array{colaborador: int, contato: int, grupo: string, pontoFocal: bool}>> */
    public array $pessoasGravadas = [];

    /** @var array<int, list<array{empresa: int, papel: string}>> */
    public array $empresasGravadas = [];

    /** @var array<int, list<int>> Contato => empresas. */
    public array $empresasDoContato = [];

    /** @var array<int, list<int>> Prospecção => as empresas parceiras de PD&I. */
    public array $parceirosGravados = [];

    public function empresa(int $id): ?array
    {
        return $this->empresas[$id] ?? null;
    }

    public function nome(int $id): string
    {
        return 'Empresa ' . $id;
    }

    public function colaboradores(array $ids): array
    {
        return array_values(array_intersect($ids, $this->colaboradoresAtivos));
    }

    public function contatos(array $ids): array
    {
        return array_values(array_intersect($ids, $this->contatosAtivos));
    }

    public function minimoQuente(): string
    {
        return $this->minimo;
    }

    public function fatorDeTempo(): string
    {
        return $this->faixas;
    }

    public function pontosDasRespostas(): string
    {
        return $this->pontosDasRespostas;
    }

    public function cabeca(int $id): array
    {
        return $this->cabecas[$id];
    }

    public function pessoas(int $id): array
    {
        return $this->pessoasGravadas[$id] ?? [];
    }

    public function gravarPessoas(int $id, array $pessoas): void
    {
        $this->pessoasGravadas[$id] = $pessoas;
    }

    public function empresas(int $id): array
    {
        return $this->empresasGravadas[$id] ?? [];
    }

    public function gravarEmpresas(int $id, array $empresas): void
    {
        $this->empresasGravadas[$id] = $empresas;
    }

    public function parceiros(int $id): array
    {
        return $this->parceirosGravados[$id] ?? [];
    }

    public function empresasDosContatos(array $contatos): array
    {
        return array_intersect_key($this->empresasDoContato, array_flip($contatos));
    }
}
