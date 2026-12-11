<?php

namespace Prometheus\Component\Demandas\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A demanda, para o formulário do registro (AdminModel). Só o caso de uso RegistrarDemanda a grava.
 */
class DemandaTable extends Table
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_demandas_demanda', 'id', $db, $dispatcher);
    }

    /**
     * Nada se grava pelo ciclo nativo: a demanda nasce pelo caso de uso.
     *
     * @param   bool  $updateNulls  Grava os nulos.
     *
     * @return  bool
     */
    public function store($updateNulls = true)
    {
        return false;
    }
}
