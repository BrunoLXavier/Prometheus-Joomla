<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\Moeda;

/**
 * O Comercial (etapa 4, manual, seção 4.4) como gravado: a contratação (código do domínio modelo_contratacao), o papel
 * de cada empresa da prospecção (a principal primeiro) e o valor por fonte de receita (RN-28), cada um em dinheiro
 * com moeda e, fora da moeda base, com a cotação gravada (RD-18).
 */
final class Comercial
{
    /** O código protegido do domínio modelo_contratacao que não deixa sair da etapa 4. */
    public const A_DEFINIR = 'a_definir';

    /**
     * @param   string                 $contratacao  O código da contratação; '' sem.
     * @param   list<string>           $papeis       O papel de cada empresa, a principal primeiro; '' sem.
     * @param   array<string, Dinheiro>  $fontes     Fonte de receita (código) => valor.
     */
    public function __construct(
        public readonly string $contratacao,
        public readonly array $papeis,
        public readonly array $fontes
    ) {
    }

    public function contratacaoDefinida(): bool
    {
        return $this->contratacao !== '' && $this->contratacao !== self::A_DEFINIR;
    }

    public function papeisDefinidos(): bool
    {
        return $this->papeis !== [] && !\in_array('', $this->papeis, true);
    }

    /**
     * A soma das fontes na moeda base, cada uma convertida pela cotação gravada, arredondada nas casas da moeda base
     * (em centavos, RN-28).
     *
     * @return  string|null  null sem fontes ou com uma que não se converte (sem cotação).
     */
    public function somaNaBase(Moeda $base): ?string
    {
        if ($this->fontes === []) {
            return null;
        }

        $soma = '0';

        foreach ($this->fontes as $valor) {
            try {
                $soma = bcadd($soma, $valor->convertido($base)->valor(), 4);
            } catch (\DomainException | \InvalidArgumentException) {
                return null;
            }
        }

        return ValorDaProspeccao::arredondar($soma, $base->casas);
    }

    /**
     * Se a soma das fontes é igual ao Valor da prospecção, sem tolerância (RN-28); com o Valor a calcular, não é.
     */
    public function fontesIgualamOValor(ValorDaProspeccao $valor): bool
    {
        $soma = $this->somaNaBase($valor->base);

        return $soma !== null && $valor->valor !== null && bccomp($soma, $valor->valor, 4) === 0;
    }
}
