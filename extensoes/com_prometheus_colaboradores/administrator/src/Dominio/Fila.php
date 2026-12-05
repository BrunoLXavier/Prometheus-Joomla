<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * Uma fila de uma área (RN-37, decisões 3A e 4A), com a ordem guardada (especificação da entrega 2, "Escolhas do
 * agente"): quem entra vai para o fim; quem sai deixa as posições recompactadas; a designação (entrega 3) manda o
 * designado para o fim; a Coordenação reordena com a versão que leu, e quem ela moveu fica com o ajuste manual. Cada
 * mudança dá uma fila nova; a versão é a lida, e quem grava a sobe.
 */
final class Fila
{
    /**
     * @param   int                  $id        A fila gravada.
     * @param   ChaveDaFila          $chave     Área e tipo.
     * @param   int                  $versao    A versão lida.
     * @param   list<PosicaoNaFila>  $posicoes  Da primeira à última.
     */
    public function __construct(
        public readonly int $id,
        public readonly ChaveDaFila $chave,
        public readonly int $versao,
        public readonly array $posicoes
    ) {
    }

    /**
     * @return  list<int>  Os colaboradores, na ordem.
     */
    public function membros(): array
    {
        return array_map(fn (PosicaoNaFila $p) => $p->colaboradorId, $this->posicoes);
    }

    /**
     * @return  int|null  A posição (a partir de 1); null se não está na fila.
     */
    public function posicaoDe(int $colaboradorId): ?int
    {
        $indice = array_search($colaboradorId, $this->membros(), true);

        return $indice === false ? null : $indice + 1;
    }

    public function comEntrada(int $colaboradorId, \DateTimeImmutable $agora): self
    {
        if ($this->posicaoDe($colaboradorId) !== null) {
            return $this;
        }

        return $this->com([...$this->posicoes, new PosicaoNaFila($colaboradorId, $agora)]);
    }

    public function semSaida(int $colaboradorId): self
    {
        return $this->com(array_values(array_filter(
            $this->posicoes,
            fn (PosicaoNaFila $p) => $p->colaboradorId !== $colaboradorId
        )));
    }

    /**
     * O designado vai para o fim, com a data da designação, e perde o ajuste manual (entrega 3).
     */
    public function designado(int $colaboradorId, \DateTimeImmutable $quando): self
    {
        $indice = $this->posicaoDe($colaboradorId) ?? throw new FilaRecusada(FilaRecusada::ORDEM_INVALIDA);
        $antes  = $this->posicoes[$indice - 1];

        return $this->com([...$this->semSaida($colaboradorId)->posicoes, $antes->designada($quando)]);
    }

    /**
     * @param   list<int>  $ordem       Os mesmos colaboradores, na ordem nova.
     * @param   int        $versaoLida  A versão que a tela leu.
     * @param   bool       $fixar       Com a ordem igual à automática, a Coordenação a fixa como ajuste manual de
     *                                  todos, em vez de voltar à automática (decisão 9C).
     *
     * @throws  FilaRecusada  VERSAO_DESATUALIZADA (a fila mudou desde a leitura) ou ORDEM_INVALIDA.
     */
    public function reordenada(array $ordem, int $versaoLida, bool $fixar = false): self
    {
        if ($versaoLida !== $this->versao) {
            throw new FilaRecusada(FilaRecusada::VERSAO_DESATUALIZADA);
        }

        $atuais = $this->membros();

        $repetido = \count($ordem) !== \count(array_unique($ordem));

        if ($repetido || array_diff($ordem, $atuais) || array_diff($atuais, $ordem)) {
            throw new FilaRecusada(FilaRecusada::ORDEM_INVALIDA);
        }

        $porId = array_combine($atuais, $this->posicoes);

        if ($ordem === $this->automatica()) {
            // Fixada, todos ficam com o ajuste manual; de volta à automática, ninguém.
            return $this->com(array_map(
                fn (int $id) => $fixar ? $porId[$id]->ajustada() : $porId[$id]->semAjuste(),
                $ordem
            ));
        }

        $movidos  = OrdemMinima::movidos(array_map(fn (int $id) => (int) array_search($id, $atuais, true), $ordem));
        $posicoes = [];

        foreach ($ordem as $indice => $id) {
            $posicoes[] = \in_array($indice, $movidos, true) ? $porId[$id]->ajustada() : $porId[$id];
        }

        return $this->com($posicoes);
    }

    /**
     * @return  list<int>  Os membros pela referência de cada um (PosicaoNaFila::referencia()), a mais antiga
     *                     primeiro; no empate, a ordem atual.
     */
    public function automatica(): array
    {
        $posicoes = $this->posicoes;
        $indices  = array_flip($this->membros());

        usort($posicoes, fn (PosicaoNaFila $a, PosicaoNaFila $b) => $a->referencia() <=> $b->referencia()
            ?: $indices[$a->colaboradorId] <=> $indices[$b->colaboradorId]);

        return array_map(fn (PosicaoNaFila $p) => $p->colaboradorId, $posicoes);
    }

    /**
     * A mesma ordem e as mesmas marcas de ajuste manual.
     */
    public function igual(self $outra): bool
    {
        $marcas = fn (self $fila) => array_map(fn (PosicaoNaFila $p) => $p->ajusteManual, $fila->posicoes);

        return $this->membros() === $outra->membros() && $marcas($this) === $marcas($outra);
    }

    /**
     * @param   list<PosicaoNaFila>  $posicoes  A ordem nova.
     */
    private function com(array $posicoes): self
    {
        return new self($this->id, $this->chave, $this->versao, $posicoes);
    }
}
