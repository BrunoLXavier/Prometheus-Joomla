<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O aviso à Coordenação da faixa acima do ticket médio de referência (RN-11, RF-TEC-003, decisões 6A e 8B), em
 * decimais na moeda base: a faixa máxima gravada, o ticket que vale agora, a última faixa avisada a todos, as pessoas
 * ativas da Coordenação e as que já receberam o aviso desta faixa máxima. Cada pessoa o recebe uma vez por faixa;
 * uma faixa nova avisa todas de novo. Sem a faixa (ou sem a cotação dela) ou sem o ticket vigente, não há aviso.
 */
final class AvisoDoTicket
{
    /** @var list<int> As pessoas ativas da Coordenação. */
    private array $coordenacao = [];

    /** @var list<int> As que já receberam o aviso desta faixa máxima. */
    private array $marcadas = [];

    public function __construct(
        public readonly ?string $maxima,
        public readonly ?string $ticket,
        public readonly ?string $avisada
    ) {
    }

    /**
     * @param  list<int>  $coordenacao  As pessoas ativas da Coordenação.
     * @param  list<int>  $marcadas     As que já receberam o aviso desta faixa máxima.
     */
    public function comPessoas(array $coordenacao, array $marcadas): self
    {
        $aviso              = new self($this->maxima, $this->ticket, $this->avisada);
        $aviso->coordenacao = $coordenacao;
        $aviso->marcadas    = $marcadas;

        return $aviso;
    }

    /**
     * @return  list<int>
     */
    public function coordenacao(): array
    {
        return $this->coordenacao;
    }

    public function acima(): bool
    {
        return $this->maxima !== null && $this->ticket !== null && bccomp($this->maxima, $this->ticket, 4) > 0;
    }

    /**
     * Sem ninguém na Coordenação, o aviso também se pede: não sai, e a ficha diz que será tentado de novo. Com todas
     * marcadas e a faixa ainda não avisada na ficha (ela voltou a um valor avisado, ou a gravação dela falhou depois
     * dos envios), também: só falta fechar a marca.
     */
    public function avisar(): bool
    {
        return $this->acima() && ($this->coordenacao === [] || $this->faltam() !== [] || !$this->avisadaATodos());
    }

    /**
     * Se todas as pessoas da Coordenação já receberam o aviso desta faixa e só falta gravá-la como avisada.
     */
    public function soFaltaFechar(): bool
    {
        return $this->acima() && $this->coordenacao !== [] && $this->faltam() === [] && !$this->avisadaATodos();
    }

    /**
     * @return  list<int>  Quem da Coordenação ainda não recebeu o aviso desta faixa.
     */
    public function faltam(): array
    {
        // A faixa avisada antes da marca por pessoa (sem nenhuma marca dela) saiu a toda a Coordenação daquela vez.
        if ($this->marcadas === [] && $this->avisadaATodos()) {
            return [];
        }

        return array_values(array_diff($this->coordenacao, $this->marcadas));
    }

    /**
     * Se a faixa máxima já ficou avisada a todos na ficha (a marca da prospecção).
     */
    public function avisadaATodos(): bool
    {
        return $this->maxima !== null && $this->avisada !== null && bccomp($this->avisada, $this->maxima, 4) === 0;
    }
}
