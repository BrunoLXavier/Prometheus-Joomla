<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Quantos contatos guardam o código de uma finalidade do tratamento (onPrometheusUsoDoValor, RD-14): a Configuração
 * pergunta antes da exclusão definitiva do valor e mostra na ficha dele.
 */
final class UsoDosValores
{
    public const DOMINIO = 'finalidade_tratamento';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  Dependencia|null  Null se nenhum contato usa o valor, ou se o domínio não é dos Contatos.
     */
    public function uso(string $dominio, string $codigo): ?Dependencia
    {
        if ($dominio !== self::DOMINIO) {
            return null;
        }

        $db         = $this->db;
        $quantidade = (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->where($db->quoteName('finalidade') . ' = :codigo')
                ->bind(':codigo', $codigo)
        )->loadResult();

        return $quantidade === 0 ? null : new Dependencia(
            Text::_('COM_PROMETHEUS_CONTATOS_USO_CONTATOS'),
            $quantidade,
            Route::_(
                'index.php?option=com_prometheus_contatos&view=contatos&filter[finalidade]=' . rawurlencode($codigo)
                    . '&filter[situacao]=todos',
                false
            )
        );
    }
}
