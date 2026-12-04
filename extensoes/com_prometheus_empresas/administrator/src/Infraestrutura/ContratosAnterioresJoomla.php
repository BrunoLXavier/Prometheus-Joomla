<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ContratosAnteriores;
use Prometheus\Component\Empresas\Administrator\Dominio\DataDoContrato;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Contratos anteriores em #__prometheus_empresas_contrato_anterior.
 */
final class ContratosAnterioresJoomla implements ContratosAnteriores
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function ativoComNumero(int $empresaId, string $origem, string $numero, int $exceto): ?int
    {
        $db       = $this->db;
        $situacao = Situacao::Ativo->value;
        $id       = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::CONTRATOS))
                ->where($db->quoteName('empresa_id') . ' = :empresa')
                ->where($db->quoteName('origem') . ' = :origem')
                ->where($db->quoteName('numero') . ' = :numero')
                ->where($db->quoteName('situacao') . ' = :situacao')
                ->where($db->quoteName('id') . ' <> :exceto')
                ->bind(':empresa', $empresaId, ParameterType::INTEGER)
                ->bind(':origem', $origem)
                ->bind(':numero', $numero)
                ->bind(':situacao', $situacao)
                ->bind(':exceto', $exceto, ParameterType::INTEGER),
            0,
            1
        )->loadResult();

        return $id === null ? null : (int) $id;
    }

    public function datasAtivasDaRaiz(string $raiz): array
    {
        $db       = $this->db;
        $situacao = Situacao::Ativo->value;
        $datas    = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('c.data'))
                ->from($db->quoteName(Tabelas::CONTRATOS, 'c'))
                ->join('INNER', $db->quoteName(Tabelas::EMPRESAS, 'e'), $db->quoteName('e.id') . ' = '
                    . $db->quoteName('c.empresa_id'))
                ->where($db->quoteName('e.raiz') . ' = :raiz')
                ->where($db->quoteName('c.situacao') . ' = :situacao')
                ->bind(':raiz', $raiz)
                ->bind(':situacao', $situacao)
        )->loadColumn();
        $fuso     = new \DateTimeZone(DataDoContrato::FUSO);

        return array_values(array_map(
            fn (string $data): \DateTimeImmutable => new \DateTimeImmutable($data . ' 00:00:00', $fuso),
            $datas
        ));
    }

    public function empresaDe(int $contratoId): ?int
    {
        $db = $this->db;
        $id = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('empresa_id'))
                ->from($db->quoteName(Tabelas::CONTRATOS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $contratoId, ParameterType::INTEGER)
        )->loadResult();

        return $id === null ? null : (int) $id;
    }
}
