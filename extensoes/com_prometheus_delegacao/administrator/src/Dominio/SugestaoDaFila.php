<?php

namespace Prometheus\Component\Delegacao\Administrator\Dominio;

/**
 * A fila de condução de uma área com a carga de cada um (RF-DEL-002, RN-34, RN-37, RN-38): sugere o primeiro, na
 * ordem da fila, com carga abaixo do limite; ninguém abaixo do limite é a fila esgotada. Escolher alguém com a carga
 * cheia, fora da ordem da fila ou com a fila esgotada exige justificativa, e o desvio fica registrado.
 */
final class SugestaoDaFila
{
    /**
     * @param   list<Candidato>     $candidatos  Na ordem da fila.
     * @param   array<int, string>  $nomes       Colaborador => nome, para as telas.
     */
    public function __construct(
        public readonly array $candidatos,
        public readonly int $limite,
        public readonly array $nomes = []
    ) {
    }

    public function sugerido(): ?Candidato
    {
        foreach ($this->candidatos as $candidato) {
            if (!$candidato->cheio($this->limite)) {
                return $candidato;
            }
        }

        return null;
    }

    public function esgotada(): bool
    {
        return $this->sugerido() === null;
    }

    public function candidato(int $colaboradorId): ?Candidato
    {
        foreach ($this->candidatos as $candidato) {
            if ($candidato->colaboradorId === $colaboradorId) {
                return $candidato;
            }
        }

        return null;
    }

    /**
     * @return  array{carga_cheia: bool, fila_esgotada: bool, desvio_da_fila: bool}  Por que a escolha pede
     *          justificativa.
     */
    public function desvios(Candidato $escolhido): array
    {
        $sugerido = $this->sugerido();

        return [
            'carga_cheia'    => $escolhido->cheio($this->limite),
            'fila_esgotada'  => $sugerido === null,
            'desvio_da_fila' => $sugerido !== null && $sugerido->colaboradorId !== $escolhido->colaboradorId,
        ];
    }

    public function exigeJustificativa(Candidato $escolhido): bool
    {
        return \in_array(true, $this->desvios($escolhido), true);
    }
}
