<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * O aceite da proposta (etapa 6, RN-77) como gravado: o valor final em dinheiro, o tipo da evidência (domínio
 * tipo_evidencia_aceite: e-mail ou ata) e a referência dela (assunto e data do e-mail, número da ata ou link, nunca o
 * documento, RN-51), a data da decisão e as lições aprendidas. A janela do aceite grava tudo e muda para Aceita de uma
 * vez.
 */
final class Aceite
{
    public readonly string $tipoEvidencia;

    public readonly string $evidencia;

    /** A data da decisão, AAAA-MM-DD; '' sem. */
    public readonly string $dataDecisao;

    /**
     * @param   array{tipoEvidencia: string, evidencia: string, dataDecisao: string}  $textos  O que se digitou.
     */
    public function __construct(public readonly ?Dinheiro $valorFinal, array $textos)
    {
        $this->tipoEvidencia = trim($textos['tipoEvidencia']);
        $this->evidencia     = trim($textos['evidencia']);
        $this->dataDecisao   = substr(trim($textos['dataDecisao']), 0, 10);
    }

    public function temValorFinal(): bool
    {
        return $this->valorFinal !== null;
    }

    /**
     * A evidência vale com o tipo e a referência juntos (RN-77).
     */
    public function temEvidencia(): bool
    {
        return $this->tipoEvidencia !== '' && $this->evidencia !== '';
    }

    public function temDataDaDecisao(): bool
    {
        return $this->dataDecisao !== '';
    }

    /**
     * @throws  ProspeccaoRecusada  DATA_FUTURA: a data da decisão depois de hoje, em America/Sao_Paulo;
     *                              VALOR_NEGATIVO: o valor final abaixo de zero.
     */
    public function conferir(\DateTimeImmutable $agora): void
    {
        $hoje = $agora->setTimezone(new \DateTimeZone(Temperatura::FUSO))->format('Y-m-d');

        if ($this->dataDecisao > $hoje) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::DATA_FUTURA);
        }

        if ($this->valorFinal !== null && bccomp($this->valorFinal->valor(), '0', 4) < 0) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::VALOR_NEGATIVO);
        }
    }
}
