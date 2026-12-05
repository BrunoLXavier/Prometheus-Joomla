<?php

namespace Prometheus\Component\Colaboradores\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Fila de uma área (RN-37): pela tabela, só o check-out, que é a reserva de quem a reordena. A ordem e a versão
 * mudam só pelos casos de uso (FilasDasAreasJoomla).
 */
class FilaTable extends Table
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_colaboradores_fila', 'id', $db, $dispatcher);
    }

    /**
     * A fila não se grava pela ficha (FilaController recusa o save).
     *
     * @param   bool  $updateNulls  Grava também os nulos.
     *
     * @return  bool
     */
    public function store($updateNulls = true)
    {
        return false;
    }
}
