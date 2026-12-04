<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Component\Empresas\Administrator\Extension\Cnae;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Quantos registros das Empresas guardam o código de um valor de domínio (onPrometheusUsoDoValor, RD-14): a
 * Configuração pergunta antes da exclusão definitiva do valor e mostra na ficha dele.
 */
final class UsoDosValores
{
    /**
     * Domínio => tabela, coluna e a chave do que depende.
     */
    private const COLUNAS = [
        'tipo_empresa'     => [Tabelas::EMPRESAS, 'tipo', 'COM_PROMETHEUS_EMPRESAS_USO_EMPRESAS'],
        'porte'            => [Tabelas::EMPRESAS, 'porte', 'COM_PROMETHEUS_EMPRESAS_USO_EMPRESAS'],
        'fonte_porte'      => [Tabelas::EMPRESAS, 'fonte_porte', 'COM_PROMETHEUS_EMPRESAS_USO_EMPRESAS'],
        'uf'               => [Tabelas::EMPRESAS, 'uf', 'COM_PROMETHEUS_EMPRESAS_USO_EMPRESAS'],
        Cnae::DOMINIO      => [Tabelas::EMPRESAS, 'cnae', 'COM_PROMETHEUS_EMPRESAS_USO_EMPRESAS'],
        'origem_contrato'  => [Tabelas::CONTRATOS, 'origem', 'COM_PROMETHEUS_EMPRESAS_USO_CONTRATOS'],
        'natureza_servico' => [Tabelas::CONTRATOS, 'natureza', 'COM_PROMETHEUS_EMPRESAS_USO_CONTRATOS'],
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  Dependencia|null  Null se nenhum registro usa o valor, ou se o domínio não é das Empresas.
     */
    public function uso(string $dominio, string $codigo): ?Dependencia
    {
        $consulta = $dominio === Cnae::SEGMENTO ? $this->doSegmento($codigo) : $this->daColuna($dominio, $codigo);

        if ($consulta === null) {
            return null;
        }

        $quantidade = (int) $this->db->setQuery($consulta)->loadResult();
        // O segmento é o único domínio fora de COLUNAS que chega aqui: é das empresas.
        [$tabela, , $chave] = self::COLUNAS[$dominio]
            ?? [Tabelas::EMPRESAS, '', 'COM_PROMETHEUS_EMPRESAS_USO_EMPRESAS'];
        $vista = $tabela === Tabelas::CONTRATOS ? 'contratos' : 'empresas';

        return $quantidade === 0 ? null : new Dependencia(
            Text::_($chave),
            $quantidade,
            Route::_('index.php?option=com_prometheus_empresas&view=' . $vista, false)
        );
    }

    private function daColuna(string $dominio, string $codigo): ?QueryInterface
    {
        if (!isset(self::COLUNAS[$dominio])) {
            return null;
        }

        [$tabela, $coluna] = self::COLUNAS[$dominio];
        $db                = $this->db;

        return $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName($tabela))
            ->where($db->quoteName($coluna) . ' = :codigo')
            ->bind(':codigo', $codigo);
    }

    /**
     * O segmento não se grava: usam o valor as empresas cuja CNAE é de uma divisão da seção.
     */
    private function doSegmento(string $codigo): QueryInterface
    {
        $db = $this->db;

        return $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName(Tabelas::EMPRESAS, 'e'))
            ->join('INNER', $db->quoteName(Tabelas::DIVISOES, 'd'), $db->quoteName('d.divisao') . ' = LEFT('
                . $db->quoteName('e.cnae') . ', 2)')
            ->where($db->quoteName('d.secao') . ' = :codigo')
            ->bind(':codigo', $codigo);
    }
}
