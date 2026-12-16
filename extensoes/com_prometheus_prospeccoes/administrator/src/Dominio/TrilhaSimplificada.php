<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * A trilha simplificada (RN-67, decisão 8A): calculada a cada leitura, nunca gravada nem escolhida. A prospecção
 * está nela quando atende os quatro critérios: o Valor e a faixa máxima abaixo do valor máximo, a contratação direta,
 * sem potencial de propriedade intelectual e o prazo até o máximo em meses. Antes de existir o dado de um critério
 * (ou o limite dele), o critério não é atendido e a prospecção segue o fluxo completo. Esta classe não se confunde
 * com a TrilhaDaProspeccao da aplicação, que é o contexto da auditoria.
 */
final class TrilhaSimplificada
{
    public const VALOR                   = 'valor';
    public const CONTRATACAO             = 'contratacao';
    public const PROPRIEDADE_INTELECTUAL = 'propriedade_intelectual';
    public const PRAZO                   = 'prazo';

    /** O código protegido do domínio modelo_contratacao que a trilha pede. */
    public const CONTRATACAO_DIRETA = 'contratacao_direta';

    public readonly string $contratacao;

    public readonly ?bool $potencialPi;

    public readonly ?int $prazoMeses;

    public readonly ?string $valorMaximo;

    public readonly ?int $prazoMaximoMeses;

    /**
     * @param   ValorDaProspeccao                                                    $valor    O Valor e as faixas.
     * @param   array{contratacao: string, potencialPi: ?bool, prazoMeses: ?int}       $dados    Da prospecção.
     * @param   array{valorMaximo: ?string, prazoMaximoMeses: ?int}                    $limites  Dos parâmetros
     *          (valor na moeda base); null sem vigência.
     */
    public function __construct(public readonly ValorDaProspeccao $valor, array $dados, array $limites)
    {
        $this->contratacao      = $dados['contratacao'];
        $this->potencialPi      = $dados['potencialPi'];
        $this->prazoMeses       = $dados['prazoMeses'];
        $this->valorMaximo      = $limites['valorMaximo'];
        $this->prazoMaximoMeses = $limites['prazoMaximoMeses'];
    }

    /**
     * @return  array<string, bool>  Critério => atende, na ordem da janela.
     */
    public function criterios(): array
    {
        $maxima = $this->valor->maxima;

        return [
            self::VALOR                   => $this->valor->abaixoDe($this->valorMaximo) && $maxima !== null
                && bccomp($maxima, (string) $this->valorMaximo, 4) < 0,
            self::CONTRATACAO             => $this->contratacao === self::CONTRATACAO_DIRETA,
            self::PROPRIEDADE_INTELECTUAL => $this->potencialPi === false,
            self::PRAZO                   => $this->prazoMeses !== null && $this->prazoMaximoMeses !== null
                && $this->prazoMeses <= $this->prazoMaximoMeses,
        ];
    }

    public function atende(): bool
    {
        return !\in_array(false, $this->criterios(), true);
    }
}
