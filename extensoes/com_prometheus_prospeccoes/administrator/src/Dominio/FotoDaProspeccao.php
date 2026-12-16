<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que os requisitos das transições leem da prospecção, como gravado no banco no momento da conferência (dentro da
 * transação da transição), com o porte e a UF lidos da empresa e, a partir da etapa 3, a Solução técnica, o
 * Comercial, a Proposta, o aceite e o encerramento sem conversão.
 */
final class FotoDaProspeccao
{
    public readonly string $porte;

    public readonly string $uf;

    public readonly int $liderId;

    public readonly string $temperatura;

    public readonly bool $pastaECanal;

    /** A decisão da Coordenação como gravada (domínio decisao_coordenacao), com ou sem o resultado que a pede. */
    public readonly string $decisao;

    public readonly string $justificativa;

    /** A Solução técnica, com o Valor e a trilha simplificada; null quando quem montou a foto não a leu. */
    public readonly ?SolucaoTecnica $solucaoTecnica;

    /** O Comercial (contratação, papéis e fontes de receita); null quando quem montou a foto não o leu. */
    public readonly ?Comercial $comercial;

    /** Os campos da Proposta (etapa 5); null quando quem montou a foto não os leu. */
    public readonly ?Proposta $proposta;

    /** O aceite (etapa 6); null quando quem montou a foto não o leu. */
    public readonly ?Aceite $aceite;

    /** O encerramento sem conversão (a causa principal); null quando quem montou a foto não o leu. */
    public readonly ?Encerramento $encerramento;

    /**
     * @param   list<array{grupo: string, pontoFocal: bool}>  $pessoas       As pessoas.
     * @param   Qualificacao                                  $qualificacao  O questionário.
     * @param   array{porte: string, uf: string, liderId: int, temperatura: string, linkPasta: string,
     *                linkCanal: string, decisao: string, justificativa: string,
     *                solucaoTecnica?: ?SolucaoTecnica, comercial?: ?Comercial, proposta?: ?Proposta,
     *                aceite?: ?Aceite, encerramento?: ?Encerramento}  $campos  O resto.
     * @param   RegistroDaApresentacao                        $apresentacao  O registro da apresentação.
     */
    public function __construct(
        public readonly array $pessoas,
        public readonly Qualificacao $qualificacao,
        array $campos,
        public readonly RegistroDaApresentacao $apresentacao
    ) {
        $this->porte         = $campos['porte'];
        $this->uf            = $campos['uf'];
        $this->liderId       = $campos['liderId'];
        $this->temperatura   = $campos['temperatura'];
        $this->pastaECanal   = $campos['linkPasta'] !== '' && $campos['linkCanal'] !== '';
        $this->decisao       = $campos['decisao'];
        $this->justificativa = $campos['justificativa'];
        $this->solucaoTecnica = $campos['solucaoTecnica'] ?? null;
        $this->comercial      = $campos['comercial'] ?? null;
        $this->proposta       = $campos['proposta'] ?? null;
        $this->aceite         = $campos['aceite'] ?? null;
        $this->encerramento   = $campos['encerramento'] ?? null;
    }
}
