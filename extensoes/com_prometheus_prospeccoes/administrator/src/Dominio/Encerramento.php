<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O encerramento sem conversão (RN-21, decisão 3A) como gravado: a causa principal (domínio motivo_nao_conversao), a
 * data da decisão e as lições aprendidas, opcionais. A janela de encerramento grava tudo e muda para Recusada,
 * Desistência ou Não aderente de uma vez; a decisão da Coordenação que encerra na Triagem e a transição fora do quadro
 * para esses status, também.
 */
final class Encerramento
{
    public readonly string $causa;

    /** A data da decisão, AAAA-MM-DD; '' sem. */
    public readonly string $dataDecisao;

    public readonly string $licoes;

    /**
     * @param   array{causa: string, dataDecisao: string, licoes: string}  $textos  O que se digitou.
     */
    public function __construct(array $textos)
    {
        $this->causa       = trim($textos['causa']);
        $this->dataDecisao = substr(trim($textos['dataDecisao']), 0, 10);
        $this->licoes      = trim($textos['licoes']);
    }

    public function temCausa(): bool
    {
        return $this->causa !== '';
    }

    /**
     * @throws  ProspeccaoRecusada  DATA_FUTURA: a data da decisão depois de hoje.
     */
    public function conferir(\DateTimeImmutable $agora): void
    {
        DataDaDecisao::conferir($this->dataDecisao, $agora);
    }
}
