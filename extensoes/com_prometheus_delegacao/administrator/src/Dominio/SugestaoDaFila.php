<?php

namespace Prometheus\Component\Delegacao\Administrator\Dominio;

/**
 * A fila de condução ou de execução de uma área com a carga de cada um (RF-DEL-002, RN-34, RN-35, RN-37, RN-38):
 * sugere o primeiro, na ordem, com carga abaixo do limite; ninguém abaixo do limite é a fila esgotada. Escolher
 * alguém com a carga cheia, fora da ordem ou com a fila esgotada exige justificativa, e o desvio fica registrado.
 */
final class SugestaoDaFila
{
    /** O responsável pela execução já aceita: fica na fila, mas não é sugerido (decisão 7B); 0 sem ele. */
    private int $atual = 0;

    /**
     * @param   list<Candidato>     $candidatos  Na ordem da fila.
     * @param   array<int, string>  $nomes       Colaborador => nome, para as telas.
     * @param   int                 $foraDaFila  O candidato que não é da fila (o Líder, na execução); 0 sem ele.
     */
    public function __construct(
        public readonly array $candidatos,
        public readonly int $limite,
        public readonly array $nomes = [],
        public readonly int $foraDaFila = 0
    ) {
    }

    /**
     * A execução (RN-35, decisão 4A): o Líder da prospecção primeiro, se apto a executar, e depois a fila de execução
     * da área, sem repeti-lo; a sugestão é o primeiro abaixo do limite, então o Líder com a carga cheia passa a vez.
     *
     * @param   Candidato|null      $lider  O Líder, com a posição que ele tem na fila (0 se não está nela).
     * @param   list<Candidato>     $fila   A fila de execução da área, na ordem.
     * @param   array<int, string>  $nomes  Colaborador => nome.
     */
    public static function daExecucao(?Candidato $lider, array $fila, int $limite, array $nomes): self
    {
        $outros     = array_values(array_filter(
            $fila,
            fn (Candidato $c) => $c->colaboradorId !== $lider?->colaboradorId
        ));
        $todos      = $lider === null ? $outros : [$lider, ...$outros];
        $foraDaFila = $lider !== null && \count($outros) === \count($fila) ? $lider->colaboradorId : 0;

        return new self(
            array_map(
                fn (Candidato $c, int $i) => new Candidato($c->colaboradorId, $i + 1, $c->carga, $c->principal),
                $todos,
                array_keys($todos)
            ),
            $limite,
            $nomes,
            $foraDaFila
        );
    }

    /**
     * Na execução já aceita (RN-35, decisão 7B): a sugestão pula o responsável atual, que não se escolhe de novo
     * (decisão 4B), e cai no primeiro da fila pela regra de sempre; trocar para o sugerido não pede justificativa.
     */
    public function semSugerir(int $responsavelAtual): self
    {
        $copia        = clone $this;
        $copia->atual = $responsavelAtual;

        return $copia;
    }

    public function sugerido(): ?Candidato
    {
        foreach ($this->candidatos as $candidato) {
            if ($candidato->colaboradorId !== $this->atual && !$candidato->cheio($this->limite)) {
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
