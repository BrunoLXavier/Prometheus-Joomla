<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\CadastroDeColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\ValoresAtivos;
use Prometheus\Component\Colaboradores\Administrator\Dominio\AreasDoColaborador;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ListaLivre;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PerfilDoColaborador;

/**
 * Dublê do cadastro dos colaboradores, das contas de acesso e dos valores ativos dos domínios (RF-ORG-003, RN-37).
 */
final class ColaboradoresEmMemoria implements CadastroDeColaboradores, ValoresAtivos, ParticipaDaTransacao
{
    /**
     * @var array<int, array{situacao: string, conta: int, conduzir: bool, executar: bool, areas: AreasDoColaborador,
     *     competencias: ListaLivre, setores: ListaLivre}>
     */
    public array $colaboradores = [];

    /** @var array<int, array{nome: string, interna: bool}> Usuário do Joomla => nome e se é de perfil interno. */
    public array $contas = [];

    /** @var array<string, list<string>> Domínio => códigos ativos. */
    public array $valores = ['area' => ['scf', 'iac', 'ms'], 'segmento_cnae' => ['a', 'c']];

    public int $substituicoes = 0;

    /**
     * @param   list<string>  $apoio
     */
    public function colaborador(int $id, int $conta, string $principal, array $apoio = []): void
    {
        $this->colaboradores[$id] = [
            'situacao' => 'ativo', 'conta' => $conta, 'conduzir' => true, 'executar' => false,
            'areas' => AreasDoColaborador::gravadas($principal, $apoio), 'competencias' => ListaLivre::gravada([]),
            'setores' => ListaLivre::gravada([]),
        ];
    }

    public function situacao(int $id): ?string
    {
        return $this->colaboradores[$id]['situacao'] ?? null;
    }

    public function contaDe(int $id): int
    {
        return $this->colaboradores[$id]['conta'] ?? 0;
    }

    public function nomeDaConta(int $usuarioId): ?string
    {
        return $this->contas[$usuarioId]['nome'] ?? null;
    }

    public function contaInterna(int $usuarioId): bool
    {
        return $this->contas[$usuarioId]['interna'] ?? false;
    }

    public function contaEmUso(int $usuarioId, int $outroQue): bool
    {
        foreach ($this->colaboradores as $id => $c) {
            if ($c['conta'] === $usuarioId && $id !== $outroQue) {
                return true;
            }
        }

        return false;
    }

    public function perfil(int $id): ?PerfilDoColaborador
    {
        $c = $this->colaboradores[$id] ?? null;

        return $c === null
            ? null
            : new PerfilDoColaborador($c['situacao'] === 'ativo', $c['conduzir'], $c['executar'], $c['areas']);
    }

    public function areasDe(int $id): AreasDoColaborador
    {
        return $this->colaboradores[$id]['areas'] ?? AreasDoColaborador::gravadas('', []);
    }

    public function competenciasDe(int $id): ListaLivre
    {
        return $this->colaboradores[$id]['competencias'] ?? ListaLivre::gravada([]);
    }

    public function setoresDe(int $id): ListaLivre
    {
        return $this->colaboradores[$id]['setores'] ?? ListaLivre::gravada([]);
    }

    public function substituirPerfil(
        int $id,
        AreasDoColaborador $areas,
        ListaLivre $competencias,
        ListaLivre $setores
    ): void {
        $this->colaboradores[$id] = ['areas' => $areas, 'competencias' => $competencias, 'setores' => $setores]
            + $this->colaboradores[$id];
        $this->substituicoes++;
    }

    public function ativo(string $dominio, string $codigo): bool
    {
        return \in_array($codigo, $this->valores[$dominio] ?? [], true);
    }

    public function estado(): array
    {
        return ['colaboradores' => $this->colaboradores];
    }

    public function restaurar(array $estado): void
    {
        $this->colaboradores = $estado['colaboradores'];
    }
}
