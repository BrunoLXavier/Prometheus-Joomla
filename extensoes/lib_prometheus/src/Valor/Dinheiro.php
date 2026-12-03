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
        if (!self::decimalValido($valor) || self::casas($valor) > self::ESCALA) {
            throw new \InvalidArgumentException('valor');
        }

        if ($cotacao !== null && !$cotacao->par->de->igual($moeda)) {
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
     * @param   string  $valor  Decimal válido (decimalValido()).
     *
     * @return  int  Quantas casas decimais o texto tem.
     */
    public static function casas(string $valor): int
    {
        $ponto = strpos($valor, '.');

        return $ponto === false ? 0 : \strlen($valor) - $ponto - 1;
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
     * @throws  CotacaoAusente         Moeda diferente da base sem cotação.
     * @throws  CotacaoParaOutraMoeda  A cotação gravada é para outra moeda base.
     */
    public function convertido(Moeda $base): self
    {
        if ($this->moeda->igual($base)) {
            return $this;
        }

        if ($this->cotacao === null) {
            throw new CotacaoAusente();
        }

        if (!$this->cotacao->par->para->igual($base)) {
            throw new CotacaoParaOutraMoeda();
        }

        $produto = bcmul($this->valor, $this->cotacao->valor, self::ESCALA_DO_CALCULO);

        return new self(self::arredondar($produto), $base, null);
    }

    /**
     * Soma na mesma moeda e, fora da base, com a mesma cotação, que o resultado mantém. Valores em moedas ou com
     * cotações diferentes se somam convertidos (convertido(), RD-18).
     *
     * @param   self  $outro  Parcela.
     *
     * @return  self
     *
     * @throws  CotacoesDiferentes
     */
    public function somar(self $outro): self
    {
        if (!$this->moeda->igual($outro->moeda)) {
            throw new \InvalidArgumentException('moeda');
        }

        if (!self::mesmaCotacao($this->cotacao, $outro->cotacao)) {
            throw new CotacoesDiferentes();
        }

        return new self(bcadd($this->valor, $outro->valor, self::ESCALA), $this->moeda, $this->cotacao);
    }

    private static function mesmaCotacao(?Cotacao $uma, ?Cotacao $outra): bool
    {
        if ($uma === null || $outra === null) {
            return $uma === $outra;
        }

        return $uma->igual($outra);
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
