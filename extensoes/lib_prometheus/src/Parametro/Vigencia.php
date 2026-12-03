<?php

namespace Prometheus\Biblioteca\Parametro;

/**
 * Valor de um parâmetro num intervalo de tempo (RD-07). O intervalo é semiaberto: vale de $inicio, inclusive, até
 * $fim, exclusive (o primeiro instante em que já não vale); sem $fim, vale daí em diante.
 */
final class Vigencia
{
    /**
     * @param   string                   $valor   Valor do parâmetro, como texto; o tipo é conferido por quem grava.
     * @param   \DateTimeImmutable       $inicio  Primeiro instante em que vale.
     * @param   \DateTimeImmutable|null  $fim     Primeiro instante em que já não vale; null se não tem fim.
     * @param   string                   $motivo  Por que a vigência foi criada.
     *
     * @throws  VigenciaRecusada
     */
    public function __construct(
        public readonly string $valor,
        public readonly \DateTimeImmutable $inicio,
        public readonly ?\DateTimeImmutable $fim,
        public readonly string $motivo
    ) {
        if (trim($motivo) === '') {
            throw new VigenciaRecusada(VigenciaRecusada::MOTIVO_VAZIO);
        }

        if ($fim !== null && $fim <= $inicio) {
            throw new VigenciaRecusada(VigenciaRecusada::FIM_ANTES_DO_INICIO);
        }
    }

    public function contem(\DateTimeImmutable $instante): bool
    {
        return $this->inicio <= $instante && ($this->fim === null || $instante < $this->fim);
    }

    public function sobrepoe(self $outra): bool
    {
        return ($outra->fim === null || $this->inicio < $outra->fim)
            && ($this->fim === null || $outra->inicio < $this->fim);
    }

    /**
     * @param   \DateTimeImmutable  $fim  Início da vigência seguinte.
     *
     * @return  self  A mesma vigência, terminando em $fim.
     */
    public function encerradaEm(\DateTimeImmutable $fim): self
    {
        return new self($this->valor, $this->inicio, $fim, $this->motivo);
    }
}
