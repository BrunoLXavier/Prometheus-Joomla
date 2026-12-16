<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Log\Log;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroField;
use Prometheus\Biblioteca\Joomla\Campo\FonteDosCampos;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\ParDeMoedas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O dinheiro gravado em quatro colunas (<prefixo>valor, <prefixo>moeda, <prefixo>cotacao e <prefixo>data_cotacao):
 * fora da moeda base, com a cotação gravada (sem ela, o dinheiro não se converte e quem soma fica sem a conta).
 */
final class DinheiroGravado
{
    /**
     * O dinheiro das partes de um campo de dinheiro de subformulário (moeda, valor, cotação e data), aparadas.
     *
     * @param   array<string, string>  $partes  As partes, como o filtro do formulário as deixou.
     *
     * @throws  \DomainException  Moeda fora do cadastro, decimal inválido, cotação ausente ou inválida.
     */
    public static function dasPartes(array $partes): Dinheiro
    {
        $partes = array_map(fn (string $parte) => trim((string) ($partes[$parte] ?? '')), array_combine(
            DinheiroField::PARTES,
            DinheiroField::PARTES
        ));

        try {
            return DinheiroField::dasPartes($partes);
        } catch (\Exception $e) {
            throw new \DomainException($e->getMessage(), 0, $e);
        }
    }

    /**
     * @param   object  $linha    A linha com as quatro colunas.
     * @param   string  $prefixo  O prefixo das colunas ('faixa_minima_', ou '' nas tabelas só de dinheiro).
     *
     * @return  Dinheiro|null  null sem valor; moeda fora do cadastro ou decimal mal gravado também (o log diz por quê).
     */
    public static function daLinha(FonteDosCampos $fonte, object $linha, string $prefixo): ?Dinheiro
    {
        $colunas = get_object_vars($linha);
        $valor   = $colunas[$prefixo . 'valor'] ?? null;

        if ($valor === null) {
            return null;
        }

        try {
            $moeda   = $fonte->moeda((string) $colunas[$prefixo . 'moeda']);
            $base    = $fonte->moedaBase();
            $taxa    = $colunas[$prefixo . 'cotacao'] ?? null;
            $data    = $colunas[$prefixo . 'data_cotacao'] ?? null;
            $cotacao = $moeda->igual($base) || $taxa === null || $data === null ? null : new Cotacao(
                new ParDeMoedas($moeda, $base),
                (string) $taxa,
                new \DateTimeImmutable((string) $data),
                DinheiroField::FONTE_DIGITADA
            );

            return Dinheiro::fromString((string) $valor, $moeda, $cotacao);
        } catch (\Exception $e) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add('dinheiro ' . $prefixo . ': ' . $e::class . ': ' . $e->getMessage(), Log::WARNING, 'prometheus');

            return null;
        }
    }
}
