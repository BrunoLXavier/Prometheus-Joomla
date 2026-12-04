<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Bloqueio\LiberacaoDoBloqueio;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta\Desbloqueio;

/**
 * Dublê do bloqueio de edição (RF-BAS-003 a 007): guarda as posses na memória e libera só a posse como foi lida.
 */
final class BloqueioEmMemoria implements Bloqueio, LiberacaoDoBloqueio, Desbloqueio
{
    /** @var array<string, Posse> */
    private array $posses = [];

    /** @var list<array{string, int, int}> Contexto, registro e usuário de cada exigência atendida. */
    public array $exigidos = [];

    public function abrir(string $contexto, int $id, Posse $posse): void
    {
        $this->posses[$contexto . '#' . $id] = $posse;
    }

    public function de(string $contexto, int $id): ?Posse
    {
        return $this->posses[$contexto . '#' . $id] ?? null;
    }

    public function exigir(string $contexto, int $id, int $usuarioId): void
    {
        $posse = $this->de($contexto, $id);

        if ($posse === null || $posse->usuarioId !== $usuarioId) {
            throw new SemBloqueio($posse);
        }

        $this->exigidos[] = [$contexto, $id, $usuarioId];
    }

    public function liberar(string $contexto, int $id, Posse $comoLida): bool
    {
        if ($this->de($contexto, $id) != $comoLida) {
            return false;
        }

        unset($this->posses[$contexto . '#' . $id]);

        return true;
    }
}
