<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\ParametrosComVigencia;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;

/**
 * Dublê do cadastro de parâmetros com vigência (RD-07): um parâmetro por id, com tipo e moeda.
 */
final class ParametrosEmMemoria implements ParametrosComVigencia
{
    /** @var array<int, string> Código de cada id. */
    private array $codigos = [];

    /** @var array<string, Parametro> */
    public array $parametros = [];

    /** @var array<string, TipoDoParametro> */
    private array $tipos = [];

    /** @var array<string, string> */
    private array $moedas = [];

    /** @var array<int, array{int, \DateTimeImmutable}> Parâmetro e início de cada vigência, por id da vigência. */
    private array $vigencias = [];

    /** @var array<int, string> Motivo de cada vigência cancelada. */
    public array $canceladas = [];

    public function guardar(int $id, Parametro $parametro, TipoDoParametro $tipo, ?string $moeda = null): void
    {
        $this->codigos[$id]                  = $parametro->codigo;
        $this->parametros[$parametro->codigo] = $parametro;
        $this->tipos[$parametro->codigo]      = $tipo;

        if ($moeda !== null) {
            $this->moedas[$parametro->codigo] = $moeda;
        }
    }

    public function numerarVigencia(int $vigenciaId, int $parametroId, \DateTimeImmutable $inicio): void
    {
        $this->vigencias[$vigenciaId] = [$parametroId, $inicio];
    }

    public function porCodigo(string $codigo): Parametro
    {
        return $this->parametros[$codigo];
    }

    public function gravar(Parametro $p): void
    {
        $this->parametros[$p->codigo] = $p;
    }

    public function codigoDe(int $parametroId): string
    {
        return $this->codigos[$parametroId] ?? throw new RegistroInexistente($parametroId);
    }

    public function tipoDe(string $codigo): TipoDoParametro
    {
        return $this->tipos[$codigo];
    }

    public function moedaDe(string $codigo): ?string
    {
        return $this->moedas[$codigo] ?? null;
    }

    public function renovacaoAnual(string $codigo): bool
    {
        return false;
    }

    public function inicioDaVigencia(int $vigenciaId, int $parametroId): \DateTimeImmutable
    {
        $vigencia = $this->vigencias[$vigenciaId] ?? null;

        if ($vigencia === null || $vigencia[0] !== $parametroId || isset($this->canceladas[$vigenciaId])) {
            throw new RegistroInexistente($vigenciaId);
        }

        return $vigencia[1];
    }

    public function cancelar(int $vigenciaId, string $motivo): void
    {
        $this->canceladas[$vigenciaId] = $motivo;
    }
}
