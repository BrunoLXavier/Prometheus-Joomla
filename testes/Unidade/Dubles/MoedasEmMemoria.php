<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\CadastroDeMoedas;

/**
 * Dublê do cadastro de moedas (RD-15): casas decimais por código, situação e se há valores fora da base.
 */
final class MoedasEmMemoria implements CadastroDeMoedas
{
    /** @var array<string, array{int, bool}> Casas e se está ativa, por código. */
    private array $moedas = [];

    public bool $haValores = false;

    public function guardar(string $codigo, int $casas, bool $ativa = true): self
    {
        $this->moedas[$codigo] = [$casas, $ativa];

        return $this;
    }

    public function casasDaAtiva(string $codigo): ?int
    {
        $moeda = $this->moedas[$codigo] ?? null;

        return $moeda !== null && $moeda[1] ? $moeda[0] : null;
    }

    public function casas(string $codigo): ?int
    {
        return ($this->moedas[$codigo] ?? null)[0] ?? null;
    }

    public function haValoresForaDaBase(string $moedaBase): bool
    {
        return $this->haValores;
    }
}
