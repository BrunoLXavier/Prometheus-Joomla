<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O que os requisitos das transições leem da prospecção, como gravado no banco no momento da conferência (dentro da
 * transação da transição), com o porte e a UF lidos da empresa.
 */
final class FotoDaProspeccao
{
    /**
     * @param   list<array{grupo: string, pontoFocal: bool}>  $pessoas  As pessoas da prospecção.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $status,
        public readonly string $porte,
        public readonly string $uf,
        public readonly array $pessoas,
        public readonly Qualificacao $qualificacao,
        public readonly int $liderId,
        public readonly string $temperatura
    ) {
    }
}
