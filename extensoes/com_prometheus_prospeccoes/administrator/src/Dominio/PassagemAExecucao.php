<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * A passagem da prospecção Aceita à execução (RN-30, decisão 5C): o contrato (data de assinatura e número), o valor
 * por fonte de receita, com a soma igual ao Valor da prospecção (RN-28), e a receita prevista por ano civil, com a
 * soma igual ao valor final do aceite. As somas são na moeda base, pela cotação gravada (RD-18), em centavos, sem
 * tolerância. A passagem está completa com a data de assinatura, as fontes e as receitas; o quadro da Aceita e o
 * serviço público (a delegação da execução) a perguntam aqui.
 */
final class PassagemAExecucao
{
    /** A data de assinatura, AAAA-MM-DD; '' sem. */
    public readonly string $dataAssinatura;

    public readonly string $numeroContrato;

    /** @var array<int, Dinheiro>  Ano civil => receita prevista. */
    public readonly array $receitas;

    /**
     * @param   array{dataAssinatura: string, numeroContrato: string, receitas: array<int, Dinheiro>}  $contrato
     * @param   Comercial|null          $comercial  As fontes de receita; null sem o Comercial.
     * @param   ValorDaProspeccao|null  $valor      O Valor da prospecção (com a moeda base); null sem a moeda base.
     * @param   Dinheiro|null           $valorFinal O valor final do aceite; null sem.
     */
    public function __construct(
        array $contrato,
        private readonly ?Comercial $comercial,
        public readonly ?ValorDaProspeccao $valor,
        public readonly ?Dinheiro $valorFinal
    ) {
        $this->dataAssinatura = substr(trim($contrato['dataAssinatura']), 0, 10);
        $this->numeroContrato = trim($contrato['numeroContrato']);
        $this->receitas       = $contrato['receitas'];
    }

    public function contratoRegistrado(): bool
    {
        return $this->dataAssinatura !== '' && $this->numeroContrato !== '';
    }

    public function fontesIgualamOValor(): bool
    {
        return $this->valor !== null && $this->comercial !== null
            && $this->comercial->fontesIgualamOValor($this->valor);
    }

    /**
     * @return  string|null  A soma das receitas na moeda base; null sem receitas, sem a moeda base ou com uma receita
     *                       que não se converte.
     */
    public function somaDasReceitas(): ?string
    {
        return $this->valor === null ? null : SomaNaBase::de($this->receitas, $this->valor->base);
    }

    /**
     * @return  string|null  O valor final na moeda base, em centavos; null sem ele ou sem a cotação.
     */
    public function valorFinalNaBase(): ?string
    {
        if ($this->valor === null || $this->valorFinal === null) {
            return null;
        }

        $naBase = SomaNaBase::convertido($this->valorFinal, $this->valor->base);

        return $naBase === null ? null : ValorDaProspeccao::arredondar($naBase, $this->valor->base->casas);
    }

    /**
     * Se a soma das receitas por ano é igual ao valor final, sem tolerância.
     */
    public function receitasIgualamOValorFinal(): bool
    {
        $soma  = $this->somaDasReceitas();
        $final = $this->valorFinalNaBase();

        return $soma !== null && $final !== null && bccomp($soma, $final, 4) === 0;
    }

    /**
     * A passagem à execução completa (RN-30): data de assinatura, valor por fonte e receita por ano.
     */
    public function completa(): bool
    {
        return $this->dataAssinatura !== '' && $this->fontesIgualamOValor() && $this->receitasIgualamOValorFinal();
    }
}
