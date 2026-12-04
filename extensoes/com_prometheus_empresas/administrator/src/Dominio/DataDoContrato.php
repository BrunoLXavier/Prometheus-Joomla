<?php

namespace Prometheus\Component\Empresas\Administrator\Dominio;

/**
 * Data do contrato anterior (RF-ORG-004): um dia (AAAA-MM-DD) que existe e não é futuro no fuso do sistema, onde o
 * dia de hoje é contado.
 */
final class DataDoContrato
{
    /** O fuso em que as datas se exibem e o dia de hoje se conta (AGENTS.md, seção 12). */
    public const FUSO = 'America/Sao_Paulo';

    private function __construct(public readonly \DateTimeImmutable $dia)
    {
    }

    /**
     * @param   string              $dia    AAAA-MM-DD, com ou sem hora (que se descarta).
     * @param   \DateTimeImmutable  $agora  Agora, em qualquer fuso.
     *
     * @throws  ContratoRecusado  DATA_INVALIDA ou DATA_FUTURA.
     */
    public static function de(string $dia, \DateTimeImmutable $agora): self
    {
        if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/', trim($dia), $partes)) {
            throw new ContratoRecusado(ContratoRecusado::DATA_INVALIDA);
        }

        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', $partes[1], new \DateTimeZone(self::FUSO));

        if ($data === false || $data->format('Y-m-d') !== $partes[1]) {
            throw new ContratoRecusado(ContratoRecusado::DATA_INVALIDA);
        }

        return $data > self::hoje($agora) ? throw new ContratoRecusado(ContratoRecusado::DATA_FUTURA) : new self($data);
    }

    /**
     * @return  \DateTimeImmutable  Hoje, à meia-noite, no fuso do sistema.
     */
    public static function hoje(\DateTimeImmutable $agora): \DateTimeImmutable
    {
        $fuso = new \DateTimeZone(self::FUSO);

        return new \DateTimeImmutable($agora->setTimezone($fuso)->format('Y-m-d'), $fuso);
    }
}
