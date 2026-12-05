<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\AnosDeClienteNovo;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\CadastroDeEmpresas;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ContratosAnteriores;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ProspeccoesAceitasDaRaiz;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;

/**
 * Dublê do cadastro das empresas, dos contratos anteriores, das prospecções aceitas e do parâmetro de cliente novo
 * (RF-ORG-001 a 004, RN-25).
 */
final class EmpresasEmMemoria implements
    CadastroDeEmpresas,
    ContratosAnteriores,
    ProspeccoesAceitasDaRaiz,
    AnosDeClienteNovo
{
    /** @var array<int, array{cnpj: string, ativa: bool}> */
    public array $empresas = [];

    /** @var array<int, array{empresa: int, origem: string, numero: string, data: string, ativo: bool}> */
    public array $contratos = [];

    public int $aceitas = 0;

    public int $anos = 3;

    public function empresa(int $id, string $cnpj, bool $ativa = true): void
    {
        $this->empresas[$id] = ['cnpj' => $cnpj, 'ativa' => $ativa];
    }

    public function contrato(int $id, int $empresa, string $numero, string $data): void
    {
        $this->contratos[$id] = ['empresa' => $empresa, 'origem' => 'isi_svp', 'numero' => $numero, 'data' => $data,
            'ativo' => true];
    }

    public function inativarContrato(int $id): void
    {
        $this->contratos[$id]['ativo'] = false;
    }

    public function idDoCnpj(string $cnpj): ?int
    {
        $id = array_search($cnpj, array_column($this->empresas, 'cnpj', null), true);

        return $id === false ? null : array_keys($this->empresas)[$id];
    }

    public function matrizDaRaiz(string $raiz): ?int
    {
        foreach ($this->empresas as $id => $empresa) {
            if ($empresa['cnpj'] === $raiz . Cnpj::ORDEM_DA_MATRIZ . substr($empresa['cnpj'], 12)) {
                return $id;
            }
        }

        return null;
    }

    public function ativa(int $id): ?bool
    {
        return isset($this->empresas[$id]) ? $this->empresas[$id]['ativa'] : null;
    }

    public function identificacao(int $id): ?array
    {
        $cnpj = $this->empresas[$id]['cnpj'] ?? null;

        return $cnpj === null
            ? null
            : ['raiz' => substr($cnpj, 0, 8), 'ordem' => substr($cnpj, 8, 4), 'razaoSocial' => 'Fictícia ' . $id];
    }

    public function ativoComNumero(int $empresaId, string $origem, string $numero, int $exceto): ?int
    {
        foreach ($this->contratos as $id => $c) {
            $mesmo = $c['empresa'] === $empresaId && $c['origem'] === $origem && $c['numero'] === $numero;

            if ($mesmo && $c['ativo'] && $id !== $exceto) {
                return $id;
            }
        }

        return null;
    }

    public function datasAtivasDaRaiz(string $raiz): array
    {
        $datas = [];

        foreach ($this->contratos as $c) {
            if ($c['ativo'] && str_starts_with($this->empresas[$c['empresa']]['cnpj'] ?? '', $raiz)) {
                $datas[] = new \DateTimeImmutable($c['data'], new \DateTimeZone('America/Sao_Paulo'));
            }
        }

        return $datas;
    }

    public function empresaDe(int $contratoId): ?int
    {
        return $this->contratos[$contratoId]['empresa'] ?? null;
    }

    public function desde(string $raiz, \DateTimeImmutable $inicio): int
    {
        return $this->aceitas;
    }

    public function anos(): int
    {
        return $this->anos;
    }
}
