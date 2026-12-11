<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que o questionário de qualificação grava na prospecção (C11, C12, C37 e o TRL inicial) e a decisão da
 * Coordenação quando o resultado pede a reunião semanal (RN-60).
 */
final class Qualificacao
{
    /** O resultado que pede a decisão da Coordenação (valor protegido do domínio resultado_aderencia). */
    public const AVALIAR = 'avaliar_na_reuniao_semanal';

    /** A escala TRL (Technology Readiness Level). */
    private const TRL_MINIMO = 1;
    private const TRL_MAXIMO = 9;

    /**
     * @param   list<string>  $areasDeApoio  Códigos do domínio area, sem a principal.
     */
    public function __construct(
        public readonly string $resultado,
        public readonly string $area,
        public readonly array $areasDeApoio,
        public readonly string $natureza
    ) {
        if (\in_array($area, $areasDeApoio, true)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::RESULTADO_INVALIDO);
        }
    }

    /** O TRL inicial que o questionário dá (RF-DEM-014); null sem a pergunta de maturidade tecnológica. */
    private ?int $trlInicial = null;

    /** A decisão da Coordenação (domínio decisao_coordenacao); só cabe quando o resultado pede a reunião semanal. */
    private string $decisao = '';

    public function comDecisao(string $decisao): self
    {
        if ($decisao !== '' && !$this->pedeDecisao()) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::RESULTADO_INVALIDO);
        }

        $copia          = clone $this;
        $copia->decisao = $decisao;

        return $copia;
    }

    /**
     * O nível da escala TRL, de 1 a 9; fora dela, nenhum.
     */
    public function comTrlInicial(?int $nivel): self
    {
        $copia             = clone $this;
        $naEscala          = $nivel !== null && $nivel >= self::TRL_MINIMO && $nivel <= self::TRL_MAXIMO;
        $copia->trlInicial = $naEscala ? $nivel : null;

        return $copia;
    }

    public function trlInicial(): ?int
    {
        return $this->trlInicial;
    }

    /**
     * Se a decisão cumpre o que a reunião semanal pede: uma decisão de fato, nunca o próprio "Avaliar na reunião
     * semanal" (o código do resultado, que um registro antigo poderia guardar).
     */
    public function decidida(): bool
    {
        return $this->decisao !== '' && $this->decisao !== self::AVALIAR;
    }

    public function pedeDecisao(): bool
    {
        return $this->resultado === self::AVALIAR;
    }
}
