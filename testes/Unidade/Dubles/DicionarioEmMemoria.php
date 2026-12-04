<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * Dublê do dicionário dos termos (RF-I18N-006): termos por id, com situação, a marca da semente e o check-out, que
 * abre a posse no bloqueio em memória como o check-out do Joomla.
 */
final class DicionarioEmMemoria implements Dicionario
{
    /** @var array<int, TermoDoDicionario> */
    public array $termos = [];

    /** @var array<int, true> */
    private array $inativos = [];

    /** @var array<string, true> */
    public array $semeados = [];

    /** @var list<int> Ids devolvidos (check-in). */
    public array $devolvidos = [];

    private int $proximoId = 1;

    public function __construct(private readonly BloqueioEmMemoria $bloqueio, private readonly string $contexto)
    {
    }

    public function guardar(TermoDoDicionario $termo, bool $ativo = true): int
    {
        $id                = $this->proximoId++;
        $this->termos[$id] = $termo;

        if (!$ativo) {
            $this->inativos[$id] = true;
        }

        return $id;
    }

    public function ativos(): array
    {
        return array_diff_key($this->termos, $this->inativos);
    }

    public function porCodigo(): array
    {
        $porCodigo = [];

        foreach ($this->termos as $termo) {
            $porCodigo[$termo->codigo] = $termo;
        }

        return $porCodigo;
    }

    public function idDe(string $codigo): ?int
    {
        foreach ($this->termos as $id => $termo) {
            if ($termo->codigo === $codigo) {
                return $id;
            }
        }

        return null;
    }

    public function sinonimosDe(int $id): Sinonimos
    {
        return $this->termos[$id]->sinonimos;
    }

    public function trocarSinonimos(int $id, Sinonimos $sinonimos): void
    {
        $this->termos[$id] = $this->termos[$id]->comSinonimos($sinonimos);
    }

    public function criarDoArquivo(TermoDoDicionario $termo): int
    {
        return $this->guardar($termo);
    }

    public function semeados(): array
    {
        return $this->semeados;
    }

    public function marcarSemeados(array $codigos): void
    {
        $this->semeados += array_fill_keys($codigos, true);
    }

    public function pegar(int $id, int $usuarioId): bool
    {
        if ($this->bloqueio->de($this->contexto, $id) !== null) {
            return false;
        }

        $this->bloqueio->abrir($this->contexto, $id, new Posse($usuarioId, new \DateTimeImmutable(), null));

        return true;
    }

    public function devolver(int $id, int $usuarioId): void
    {
        $posse = $this->bloqueio->de($this->contexto, $id);

        if ($posse !== null && $posse->usuarioId === $usuarioId) {
            $this->bloqueio->liberar($this->contexto, $id, $posse);
        }

        $this->devolvidos[] = $id;
    }
}
