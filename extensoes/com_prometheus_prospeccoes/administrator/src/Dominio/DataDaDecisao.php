<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * A data da decisão da empresa, que o aceite e o encerramento sem conversão gravam (C30): até hoje, em
 * America/Sao_Paulo.
 */
final class DataDaDecisao
{
    /**
     * @param   string  $data  AAAA-MM-DD; '' sem.
     *
     * @throws  ProspeccaoRecusada  DATA_FUTURA: depois de hoje.
     */
    public static function conferir(string $data, \DateTimeImmutable $agora): void
    {
        if ($data > $agora->setTimezone(new \DateTimeZone(Temperatura::FUSO))->format('Y-m-d')) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::DATA_FUTURA);
        }
    }
}
