<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Resposta de um componente a um requisito pedido para a transição de um registro de outro.
 */
final class RequisitoDaTransicao
{
    /** O resumo da regra, já traduzido, para o ⓘ da pendência (no quadro e na recusa); vazio se não houver. */
    private string $dica = '';

    /** A linha que explica o requisito no quadro da ficha, já traduzida; vazia se não houver. */
    private string $explicacao = '';

    /**
     * O que falta neste registro, com os dados dele, já traduzido ("a soma (R$ 400.000,00) é menor que o Valor
     * (R$ 450.000,00)"), para a recusa da transição; vazio se não houver. O quadro fica só com a descrição.
     */
    private string $detalhe = '';

    /**
     * @param   string  $codigo     Código do requisito pedido (o do cadastro no com_prometheus_regras).
     * @param   string  $descricao  O que falta, já traduzido por quem impõe.
     * @param   bool    $cumprido   Se o registro já cumpre o requisito.
     * @param   string  $link       URL interna (não roteada) onde se cumpre o requisito; vazia se não houver.
     */
    public function __construct(
        public readonly string $codigo,
        public readonly string $descricao,
        public readonly bool $cumprido,
        public readonly string $link = ''
    ) {
    }

    public function comDica(string $dica): self
    {
        $copia       = clone $this;
        $copia->dica = $dica;

        return $copia;
    }

    public function comExplicacao(string $explicacao): self
    {
        $copia             = clone $this;
        $copia->explicacao = $explicacao;

        return $copia;
    }

    public function comDetalhe(string $detalhe): self
    {
        $copia          = clone $this;
        $copia->detalhe = $detalhe;

        return $copia;
    }

    public function detalhe(): string
    {
        return $this->detalhe;
    }

    public function explicacao(): string
    {
        return $this->explicacao;
    }

    public function dica(): string
    {
        return $this->dica;
    }
}
