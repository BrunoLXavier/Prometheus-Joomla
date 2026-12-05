<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que impede a exclusão definitiva de uma empresa (RD-14, RF-BAS-002): os contratos anteriores dela, ativos ou
 * inativos, e o que os outros componentes respondem pelo evento onPrometheusDependenciasDoRegistro (os contatos
 * ligados, quando os Contatos estão instalados; as prospecções, a partir da entrega 3).
 */
final class VerificadorDeDependenciasDaEmpresa implements VerificadorDeDependencias
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function dependencias(int $id): array
    {
        $dependencias = [];
        $contratos    = $this->contratos($id);

        if ($contratos > 0) {
            $dependencias[] = new Dependencia(
                Text::_('COM_PROMETHEUS_EMPRESAS_DEPENDENCIA_CONTRATOS'),
                $contratos,
                Route::_('index.php?option=com_prometheus_empresas&view=contratos&filter[situacao]=todos'
                    . '&filter[empresa_id]=' . $id, false)
            );
        }

        $evento = new DependenciasDoRegistroEvent(Contexto::EMPRESAS_EMPRESA, $id);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);

        return array_merge($dependencias, $evento->dependencias());
    }

    private function contratos(int $id): int
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(Tabelas::CONTRATOS))
                ->where($db->quoteName('empresa_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();
    }
}
