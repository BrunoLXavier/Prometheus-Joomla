<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * No máximo tantas tentativas de confirmar um pedido de privacidade a cada tantos minutos, por endereço IP e por
 * e-mail (parâmetros privacidade.tentativas e privacidade.tentativas_minutos). Passado o limite, a página recusa até a
 * tentativa mais antiga que conta sair da janela.
 */
final class LimiteDeTentativas
{
    /**
     * @param   int  $maximo   Tentativas aceitas na janela.
     * @param   int  $minutos  Tamanho da janela.
     *
     * @throws  \InvalidArgumentException  Valor menor que 1.
     */
    public function __construct(public readonly int $maximo, public readonly int $minutos)
    {
        if ($maximo < 1 || $minutos < 1) {
            throw new \InvalidArgumentException('limite');
        }
    }

    /**
     * @return  \DateTimeImmutable  O começo da janela que termina agora; tentativa anterior não conta mais.
     */
    public function inicioDaJanela(\DateTimeImmutable $agora): \DateTimeImmutable
    {
        return $agora->sub($this->janela());
    }

    /**
     * @param   list<\DateTimeImmutable>  $anteriores  As outras tentativas da mesma chave na janela, sem a de agora.
     *
     * @return  \DateTimeImmutable|null  null se a tentativa de agora cabe no limite; senão, quando a próxima cabe.
     */
    public function liberaEm(array $anteriores): ?\DateTimeImmutable
    {
        if (\count($anteriores) < $this->maximo) {
            return null;
        }

        sort($anteriores);

        return $anteriores[\count($anteriores) - $this->maximo]->add($this->janela());
    }

    private function janela(): \DateInterval
    {
        return new \DateInterval('PT' . $this->minutos . 'M');
    }
}
