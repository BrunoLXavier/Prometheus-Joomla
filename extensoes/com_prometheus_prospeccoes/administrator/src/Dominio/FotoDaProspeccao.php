<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que os requisitos das transições leem da prospecção, como gravado no banco no momento da conferência (dentro da
 * transação da transição), com o porte e a UF lidos da empresa.
 */
final class FotoDaProspeccao
{
    public readonly string $porte;

    public readonly string $uf;

    public readonly int $liderId;

    public readonly string $temperatura;

    /**
     * @param   list<array{grupo: string, pontoFocal: bool}>                          $pessoas       As pessoas.
     * @param   Qualificacao                                                          $qualificacao  O questionário.
     * @param   array{porte: string, uf: string, liderId: int, temperatura: string}  $campos        O resto.
     */
    public function __construct(
        public readonly array $pessoas,
        public readonly Qualificacao $qualificacao,
        array $campos
    ) {
        $this->porte       = $campos['porte'];
        $this->uf          = $campos['uf'];
        $this->liderId     = $campos['liderId'];
        $this->temperatura = $campos['temperatura'];
    }
}
