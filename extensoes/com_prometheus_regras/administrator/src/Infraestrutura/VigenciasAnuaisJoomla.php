<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\VigenciasAnuais;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A marca renovacao_anual de #__prometheus_regras_parametro e a cópia da vigência (RN-11, decisão 7D), sobre o
 * repositório dos parâmetros.
 */
final class VigenciasAnuaisJoomla implements VigenciasAnuais
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly RepositorioDeParametrosJoomla $parametros
    ) {
    }

    public function codigos(): array
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;

        return array_map('strval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('codigo'))
                ->from($db->quoteName(RepositorioDeParametrosJoomla::PARAMETROS))
                ->where($db->quoteName('renovacao_anual') . ' = 1')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':ativo', $ativo)
                ->order($db->quoteName('codigo'))
        )->loadColumn());
    }

    /**
     * O FOR UPDATE vai no texto da consulta, que perde os binds: o código entra por quote().
     */
    public function travar(string $codigo): int
    {
        $db = $this->db;
        $id = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(RepositorioDeParametrosJoomla::PARAMETROS))
                ->where($db->quoteName('codigo') . ' = ' . $db->quote($codigo))
            . ' FOR UPDATE'
        )->loadResult();

        return $id === null ? throw new \RuntimeException('parâmetro: ' . $codigo) : (int) $id;
    }

    public function parametro(string $codigo): Parametro
    {
        return $this->parametros->porCodigo($codigo);
    }

    public function acrescentarPeloSistema(int $parametroId, Vigencia $vigencia): void
    {
        $this->parametros->inserir($parametroId, $vigencia, 0);
    }

    /**
     * Liga a marca (RegrasService::marcarRenovacaoAnual()). Idempotente: a tela só a mostra, ninguém a desliga.
     */
    public function marcar(string $codigo): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName(RepositorioDeParametrosJoomla::PARAMETROS))
                ->set($db->quoteName('renovacao_anual') . ' = 1')
                ->where($db->quoteName('codigo') . ' = :codigo')
                ->bind(':codigo', $codigo, ParameterType::STRING)
        )->execute();
    }
}
