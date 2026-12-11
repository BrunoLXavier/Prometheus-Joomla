<?php

namespace Prometheus\Biblioteca\Cotacao;

use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * Entre os boletins que o serviço de PTAX devolve (itens do "value" do OData), o de fechamento mais recente: a venda
 * dele e o dia. Boletim de abertura e intermediário não valem.
 */
final class UltimoFechamentoDaPtax
{
    /**
     * @param   list<mixed>  $boletins  Itens do JSON, cada um com tipoBoletim, dataHoraCotacao e cotacaoVenda.
     *
     * @return  array{valor: string, data: string}|null  Venda como decimal com ponto e o dia (AAAA-MM-DD); null sem
     *                                                   boletim de fechamento.
     */
    public static function de(array $boletins): ?array
    {
        $ultimo = null;

        foreach ($boletins as $boletim) {
            $item = self::fechamento($boletim);

            if ($item !== null && ($ultimo === null || $item['hora'] > $ultimo['hora'])) {
                $ultimo = $item;
            }
        }

        return $ultimo === null ? null : ['valor' => $ultimo['valor'], 'data' => substr($ultimo['hora'], 0, 10)];
    }

    /**
     * @return  array{valor: string, hora: string}|null
     */
    private static function fechamento(mixed $boletim): ?array
    {
        if (!\is_array($boletim)) {
            return null;
        }

        $tipo  = $boletim['tipoBoletim'] ?? null;
        $hora  = $boletim['dataHoraCotacao'] ?? null;
        $venda = $boletim['cotacaoVenda'] ?? null;

        if (
            !\is_string($tipo) || !str_starts_with($tipo, 'Fechamento') || !\is_string($hora)
            || !preg_match('/^\d{4}-\d{2}-\d{2}/', $hora) || !is_numeric($venda)
        ) {
            return null;
        }

        // O serviço entrega até quatro casas; o texto sai sem notação científica nem ponto flutuante a mais.
        $valor = rtrim(rtrim(number_format((float) $venda, Cotacao::CASAS, '.', ''), '0'), '.');

        return Dinheiro::decimalValido($valor) && bccomp($valor, '0', Cotacao::CASAS) > 0
            ? ['valor' => $valor, 'hora' => $hora]
            : null;
    }
}
