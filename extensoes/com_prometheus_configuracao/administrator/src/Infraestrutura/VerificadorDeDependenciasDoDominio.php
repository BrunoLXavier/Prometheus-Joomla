<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que depende de um domínio: os valores dele, ativos ou inativos. Cada valor se exclui antes, com a verificação de
 * uso dele.
 */
final class VerificadorDeDependenciasDoDominio implements VerificadorDeDependencias
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function dependencias(int $id): array
    {
        $db     = $this->db;
        $valores = (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(RepositorioDeDominiosJoomla::VALORES))
                ->where($db->quoteName('dominio_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();

        if ($valores === 0) {
            return [];
        }

        $link = Route::_('index.php?option=com_prometheus_configuracao&view=valores&dominio_id=' . $id, false);

        return [new Dependencia(Text::_('COM_PROMETHEUS_CONFIGURACAO_DEPENDENCIA_VALORES'), $valores, $link)];
    }
}
