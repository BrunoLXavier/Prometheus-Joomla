<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * A Solução técnica (etapa 3, manual, seção 4.3) como gravada: a estimativa rápida, a data da apresentação formal
 * (RN-65) e a justificativa estratégica (RN-12), com o Valor e a trilha simplificada calculados dela e o valor mínimo
 * sem justificativa que vale agora (na moeda base; null sem vigência).
 */
final class SolucaoTecnica
{
    public readonly string $dataFormal;

    public readonly string $justificativa;

    /**
     * @param   EstimativaRapida                                  $estimativa  A faixa e o prazo.
     * @param   array{dataFormal: string, justificativa: string}  $textos      A data (AAAA-MM-DD, '' sem) e o texto.
     * @param   TrilhaSimplificada                                $trilha      A trilha, com o Valor.
     * @param   string|null                                       $minimo      proposta.valor_minimo_sem_justificativa.
     */
    public function __construct(
        public readonly EstimativaRapida $estimativa,
        array $textos,
        public readonly TrilhaSimplificada $trilha,
        public readonly ?string $minimo
    ) {
        $this->dataFormal    = $textos['dataFormal'];
        $this->justificativa = trim($textos['justificativa']);
    }

    public function valor(): ValorDaProspeccao
    {
        return $this->trilha->valor;
    }

    /**
     * Se a justificativa estratégica é pedida: com o Valor abaixo do mínimo, ou ainda a calcular (só se sabe que
     * não se aplica com o Valor calculado e o mínimo vigente).
     */
    public function pedeJustificativa(): bool
    {
        $valor = $this->valor();

        return !$valor->calculado() || $this->minimo === null || $valor->abaixoDe($this->minimo);
    }

    /**
     * @throws  ProspeccaoRecusada  FAIXA_INVERTIDA: a máxima abaixo da mínima na moeda base; DATA_FUTURA: a data
     *                              da apresentação formal depois de hoje, em America/Sao_Paulo.
     */
    public function conferir(\DateTimeImmutable $agora): void
    {
        if ($this->valor()->faixaInvertida()) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::FAIXA_INVERTIDA);
        }

        $hoje = $agora->setTimezone(new \DateTimeZone(Temperatura::FUSO))->format('Y-m-d');

        if ($this->dataFormal !== '' && substr($this->dataFormal, 0, 10) > $hoje) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::DATA_FUTURA);
        }
    }
}
