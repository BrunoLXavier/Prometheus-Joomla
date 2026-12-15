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
     * @param   list<mixed>  $boletins  Itens do JSON, cada um com tipoBoletim, dataHoraCotacao e cotacaoVenda (esta
     *                                  como texto: o adaptador a lê sem passar por ponto flutuante).
     *
     * @return  array{valor: string, data: string}|null  Venda como decimal com ponto e o dia (AAAA-MM-DD); null sem
     *                                                   boletim de fechamento.
     *
     * @throws  CotacaoExternaFalhou  Boletim de fechamento sem data ou sem venda legível.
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
     * @return  array{valor: string, hora: string}|null  Null se o item não é boletim de fechamento.
     *
     * @throws  CotacaoExternaFalhou
     */
    private static function fechamento(mixed $boletim): ?array
    {
        if (!\is_array($boletim)) {
            return null;
        }

        $tipo  = $boletim['tipoBoletim'] ?? null;
        $hora  = $boletim['dataHoraCotacao'] ?? null;
        $venda = $boletim['cotacaoVenda'] ?? null;

        if (!\is_string($tipo) || !str_starts_with($tipo, 'Fechamento')) {
            return null;
        }

        // Fechamento sem data legível é resposta inválida, não "sem boletim".
        if (!\is_string($hora) || !preg_match('/^\d{4}-\d{2}-\d{2}/', $hora)) {
            throw new CotacaoExternaFalhou(CotacaoExternaFalhou::RESPOSTA_INVALIDA, 'dataHoraCotacao ilegível');
        }

        if (
            !\is_string($venda) || !Dinheiro::decimalValido($venda) || Dinheiro::casas($venda) > Cotacao::CASAS
            || bccomp($venda, '0', Cotacao::CASAS) <= 0
        ) {
            throw new CotacaoExternaFalhou(CotacaoExternaFalhou::RESPOSTA_INVALIDA, 'cotacaoVenda ilegível');
        }

        return ['valor' => $venda, 'hora' => $hora];
    }
}
