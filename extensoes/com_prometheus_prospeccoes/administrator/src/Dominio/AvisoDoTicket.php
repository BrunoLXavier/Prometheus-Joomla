<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O aviso à Coordenação da faixa acima do ticket médio de referência (RN-11, RF-TEC-003, decisão 6A), em decimais na
 * moeda base: a faixa máxima gravada, o ticket que vale agora e a última faixa avisada. Sai uma vez por faixa: quando
 * a máxima passa do ticket e é diferente da última avisada. Sem a faixa (ou sem a cotação dela) ou sem o ticket
 * vigente, não há aviso.
 */
final class AvisoDoTicket
{
    public function __construct(
        public readonly ?string $maxima,
        public readonly ?string $ticket,
        public readonly ?string $avisada
    ) {
    }

    public function acima(): bool
    {
        return $this->maxima !== null && $this->ticket !== null && bccomp($this->maxima, $this->ticket, 4) > 0;
    }

    public function avisar(): bool
    {
        return $this->acima() && ($this->avisada === null || bccomp($this->avisada, (string) $this->maxima, 4) !== 0);
    }
}
