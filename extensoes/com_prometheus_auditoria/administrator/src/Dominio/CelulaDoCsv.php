<?php

namespace Prometheus\Component\Auditoria\Administrator\Dominio;

/**
 * Texto de uma célula do CSV exportado da trilha. A planilha executa como fórmula a célula que começa por =, +, -, @,
 * tabulação ou retorno (injeção de fórmula); com um apóstrofo na frente ela vira texto. O motivo e os valores vêm de
 * quem usa o sistema, então nenhum vai cru.
 */
final class CelulaDoCsv
{
    private const INICIOS_PERIGOSOS = ['=', '+', '-', '@', "\t", "\r"];

    public static function segura(string $texto): string
    {
        return $texto !== '' && \in_array($texto[0], self::INICIOS_PERIGOSOS, true) ? "'" . $texto : $texto;
    }
}
