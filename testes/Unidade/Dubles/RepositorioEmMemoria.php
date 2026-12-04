<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\ExclusaoDefinitiva\RepositorioExcluivel;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Inativacao\RepositorioInativavel;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\Situacao;

/**
 * Dublê dos registros que se inativam, reativam e excluem definitivamente (RD-10, RD-14, RD-19).
 */
final class RepositorioEmMemoria implements RepositorioInativavel, RepositorioExcluivel, ParticipaDaTransacao
{
    /** @var array<int, array{situacao: Situacao, protegido: bool, dados: array<string, mixed>}> */
    public array $registros = [];

    /** @var array<int, string> Motivo gravado no registro, por id. */
    public array $motivos = [];

    /**
     * @param   array<string, mixed>  $dados  Os valores do registro.
     */
    public function guardar(int $id, Situacao $situacao, bool $protegido = false, array $dados = []): void
    {
        $this->registros[$id] = ['situacao' => $situacao, 'protegido' => $protegido, 'dados' => $dados];
    }

    public function situacao(int $id): Situacao
    {
        return $this->registro($id)['situacao'];
    }

    public function protegido(int $id): bool
    {
        return $this->registro($id)['protegido'];
    }

    public function mudarSituacao(int $id, Situacao $s, Motivo $m): void
    {
        $this->registros[$id]['situacao'] = $s;
        $this->motivos[$id]               = $m->texto;
    }

    public function dados(int $id): ?array
    {
        return isset($this->registros[$id]) ? $this->registros[$id]['dados'] : null;
    }

    public function excluir(int $id): void
    {
        unset($this->registros[$id]);
    }

    public function estado(): array
    {
        return ['registros' => $this->registros, 'motivos' => $this->motivos];
    }

    public function restaurar(array $estado): void
    {
        $this->registros = $estado['registros'];
        $this->motivos   = $estado['motivos'];
    }

    /**
     * @return  array{situacao: Situacao, protegido: bool, dados: array<string, mixed>}
     */
    private function registro(int $id): array
    {
        return $this->registros[$id] ?? throw new RegistroInexistente($id);
    }
}
