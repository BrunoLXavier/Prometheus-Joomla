<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Valor em dinheiro: decimal exato com moeda e, fora da moeda base, a cotação gravada (RD-08, RD-15 a RD-18).
 * Cálculo com bcmath, nunca em ponto flutuante.
 */
final class Dinheiro
{
    /**
     * Casas decimais do valor guardado.
     */
    public const ESCALA = 4;

    /**
     * Casas dos resultados intermediários, antes de arredondar para ESCALA.
     */
    public const ESCALA_DO_CALCULO = 8;

    private function __construct(
        private readonly string $valor,
        private readonly Moeda $moeda,
        private readonly ?Cotacao $cotacao
    ) {
    }

    /**
     * @param   string        $valor    Decimal com ponto e até ESCALA casas (por exemplo "-1234.5").
     * @param   Moeda         $moeda    Moeda do valor.
     * @param   Cotacao|null  $cotacao  Cotação para a moeda base, da mesma moeda do valor.
     *
     * @return  self
     */
    public static function fromString(string $valor, Moeda $moeda, ?Cotacao $cotacao = null): self
    {
        $casas = strlen(substr(strrchr($valor, '.') ?: '.', 1));

        if (!self::decimalValido($valor) || $casas > self::ESCALA) {
            throw new \InvalidArgumentException('valor');
        }

        if ($cotacao !== null && !$cotacao->de->igual($moeda)) {
            throw new \InvalidArgumentException('cotacao');
        }

        return new self(bcadd($valor, '0', self::ESCALA), $moeda, $cotacao);
    }

    /**
     * @param   string  $valor  Texto a conferir.
     *
     * @return  bool  Se é um decimal com ponto, sem expoente nem separador de milhar.
     */
    public static function decimalValido(string $valor): bool
    {
        return (bool) preg_match('/^-?\d+(?:\.\d+)?$/', $valor);
    }

    /**
     * @return  string  O valor com ESCALA casas (por exemplo "1.0000").
     */
    public function valor(): string
    {
        return $this->valor;
    }

    public function moeda(): Moeda
    {
        return $this->moeda;
    }

    public function cotacao(): ?Cotacao
    {
        return $this->cotacao;
    }

    /**
     * Valor na moeda base pela cotação gravada (RD-18), arredondado para ESCALA casas (metade para longe do zero).
     *
     * @param   Moeda  $base  Moeda base vigente.
     *
     * @return  self
     *
     * @throws  CotacaoAusente  Moeda diferente da base sem cotação.
     */
    public function convertido(Moeda $base): self
    {
        if ($this->moeda->igual($base)) {
            return $this;
        }

        if ($this->cotacao === null) {
            throw new CotacaoAusente();
        }

        $produto = bcmul($this->valor, $this->cotacao->valor, self::ESCALA_DO_CALCULO);

        return new self(self::arredondar($produto), $base, null);
    }

    /**
     * Soma na mesma moeda; valores em moedas diferentes se somam convertidos (convertido()). A cotação fica só quando
     * as duas parcelas têm a mesma.
     *
     * @param   self  $outro  Parcela.
     *
     * @return  self
     */
    public function somar(self $outro): self
    {
        if (!$this->moeda->igual($outro->moeda)) {
            throw new \InvalidArgumentException('moeda');
        }

        $cotacao = $this->cotacao == $outro->cotacao ? $this->cotacao : null;

        return new self(bcadd($this->valor, $outro->valor, self::ESCALA), $this->moeda, $cotacao);
    }

    /**
     * bcadd() corta as casas além da escala; somar meia unidade da última casa antes arredonda.
     */
    private static function arredondar(string $valor): string
    {
        $meiaUnidade = '0.' . str_repeat('0', self::ESCALA) . '5';
        $sinal       = str_starts_with($valor, '-') ? '-' : '';

        return bcadd(bcadd($valor, $sinal . $meiaUnidade, self::ESCALA_DO_CALCULO), '0', self::ESCALA);
    }
}
