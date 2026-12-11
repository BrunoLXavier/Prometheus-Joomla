<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que o questionário de qualificação grava na prospecção (C11, C12, C37) e a decisão da Coordenação quando o
 * resultado pede a reunião semanal (RN-60).
 */
final class Qualificacao
{
    /** O resultado que pede a decisão da Coordenação (valor protegido do domínio resultado_aderencia). */
    public const AVALIAR = 'avaliar_na_reuniao_semanal';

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

    /** A decisão da Coordenação (domínio resultado_aderencia); só cabe quando o resultado pede a reunião semanal. */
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

    public function decisao(): string
    {
        return $this->decisao;
    }

    public function pedeDecisao(): bool
    {
        return $this->resultado === self::AVALIAR;
    }
}
