<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As quatro colunas de um campo de dinheiro na tabela do componente (RD-15 a RD-17): <campo>_valor DECIMAL(20,4),
 * <campo>_moeda CHAR(3), <campo>_cotacao DECIMAL(20,8) e <campo>_data_cotacao DATE. O DinheiroField trabalha com as
 * partes num array; o modelo as passa às colunas ao gravar e as junta ao ler. Sem valor, as quatro ficam nulas; na
 * moeda base, a cotação e a data ficam nulas (a tela as esconde, mas o formulário as envia).
 */
final class ColunasDoDinheiro
{
    /** Parte do DinheiroField => sufixo da coluna. */
    private const SUFIXOS = [
        'valor'        => '_valor',
        'moeda'        => '_moeda',
        'cotacao'      => '_cotacao',
        'data_cotacao' => '_data_cotacao',
    ];

    /**
     * @param   string  $campo   O nome do campo no formulário, que é o prefixo das colunas.
     * @param   mixed   $partes  O valor filtrado do DinheiroField (array das partes, ou '' sem valor).
     * @param   string  $base    O código da moeda base.
     *
     * @return  array<string, string|null>  Coluna => valor.
     */
    public static function paraColunas(string $campo, mixed $partes, string $base): array
    {
        $partes = \is_array($partes) ? $partes : [];
        $valor  = trim((string) ($partes['valor'] ?? ''));
        $moeda  = strtoupper(trim((string) ($partes['moeda'] ?? '')));
        $fora   = $valor !== '' && $moeda !== $base;
        $data   = trim((string) ($partes['data_cotacao'] ?? ''));

        return [
            $campo . '_valor'        => $valor === '' ? null : $valor,
            $campo . '_moeda'        => $valor === '' ? null : ($moeda ?: $base),
            $campo . '_cotacao'      => $fora ? (trim((string) ($partes['cotacao'] ?? '')) ?: null) : null,
            $campo . '_data_cotacao' => $fora && $data !== '' ? substr($data, 0, 10) : null,
        ];
    }

    /**
     * @param   object  $linha  A linha da tabela, com as quatro colunas.
     *
     * @return  array<string, string>|string  As partes para o DinheiroField; '' sem valor gravado.
     */
    public static function dasColunas(object $linha, string $campo): array|string
    {
        $colunas = get_object_vars($linha);

        if (($colunas[$campo . '_valor'] ?? null) === null) {
            return '';
        }

        $partes = [];

        foreach (self::SUFIXOS as $parte => $sufixo) {
            $partes[$parte] = (string) ($colunas[$campo . $sufixo] ?? '');
        }

        return $partes;
    }

    /**
     * @return  list<string>  As quatro colunas do campo.
     */
    public static function colunas(string $campo): array
    {
        return array_map(fn (string $sufixo) => $campo . $sufixo, array_values(self::SUFIXOS));
    }
}
