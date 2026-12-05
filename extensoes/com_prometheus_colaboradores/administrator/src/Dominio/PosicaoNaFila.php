<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Um colaborador na fila: quando entrou, a última designação (entrega 3) e se a Coordenação o moveu à mão desde a
 * última designação (o ajuste vale até a próxima, especificação da entrega 2, "Ordem da fila guardada").
 */
final class PosicaoNaFila
{
    public function __construct(
        public readonly int $colaboradorId,
        public readonly \DateTimeImmutable $entrada,
        public readonly ?\DateTimeImmutable $ultimaDesignacao = null,
        public readonly bool $ajusteManual = false
    ) {
        if ($colaboradorId <= 0) {
            throw new \InvalidArgumentException('colaboradorId');
        }
    }

    public function ajustada(): self
    {
        return new self($this->colaboradorId, $this->entrada, $this->ultimaDesignacao, true);
    }

    public function semAjuste(): self
    {
        return new self($this->colaboradorId, $this->entrada, $this->ultimaDesignacao, false);
    }

    /**
     * @return  \DateTimeImmutable  O que dá a ordem automática: a entrada ou a última designação, a mais recente.
     */
    public function referencia(): \DateTimeImmutable
    {
        return max($this->entrada, $this->ultimaDesignacao ?? $this->entrada);
    }

    public function designada(\DateTimeImmutable $quando): self
    {
        return new self($this->colaboradorId, $this->entrada, $quando, false);
    }
}
