<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * Os campos da Proposta que são da ficha (etapa 5, decisão 1A) como gravados: o prazo em meses (o da estimativa
 * rápida, que se ajusta), os bolsistas previstos (zero vale), o potencial de propriedade intelectual, com a cláusula
 * acordada, e o link do registro nos sistemas corporativos. null: ainda não preenchido.
 */
final class Proposta
{
    public readonly string $clausula;

    public readonly string $link;

    /**
     * @param   array{clausula: string, link: string}  $textos  A cláusula acordada e o link; '' sem.
     */
    public function __construct(
        public readonly ?int $prazoMeses,
        public readonly ?int $bolsistas,
        public readonly ?bool $potencialPi,
        array $textos
    ) {
        $this->clausula = trim($textos['clausula']);
        $this->link     = trim($textos['link']);
    }

    public function prazoDefinido(): bool
    {
        return $this->prazoMeses !== null && $this->prazoMeses > 0;
    }

    public function bolsistasDefinidos(): bool
    {
        return $this->bolsistas !== null && $this->bolsistas >= 0;
    }


    public function registroNosSistemas(): bool
    {
        return $this->link !== '';
    }
}
