<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Quantos colaboradores guardam o código de uma área, de uma trilha ou de um setor (onPrometheusUsoDoValor, RD-14): a
 * Configuração pergunta antes da exclusão definitiva do valor e mostra na ficha dele.
 */
final class UsoDosValores
{
    /** Domínio => tabela e coluna onde o código fica, e o filtro da lista que acha quem o usa. */
    private const ONDE = [
        'area'          => [Tabelas::AREAS, 'area', 'area'],
        'trilha'        => [Tabelas::COLABORADORES, 'trilha', 'trilha'],
        'segmento_cnae' => [Tabelas::SETORES, 'setor', 'setor'],
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  Dependencia|null  Null se nenhum colaborador usa o valor, ou se o domínio não é dos Colaboradores.
     */
    public function uso(string $dominio, string $codigo): ?Dependencia
    {
        if (!isset(self::ONDE[$dominio])) {
            return null;
        }

        [$tabela, $coluna, $filtro] = self::ONDE[$dominio];
        $db                         = $this->db;
        $quantidade                 = (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName($tabela))
                ->where($db->quoteName($coluna) . ' = :codigo')
                ->bind(':codigo', $codigo)
        )->loadResult();

        return $quantidade === 0 ? null : new Dependencia(
            Text::_('COM_PROMETHEUS_COLABORADORES_USO_COLABORADORES'),
            $quantidade,
            Route::_(
                'index.php?option=com_prometheus_colaboradores&view=colaboradores&filter[' . $filtro . ']='
                    . rawurlencode($codigo) . '&filter[situacao]=todos',
                false
            )
        );
    }
}
