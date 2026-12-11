<?php

namespace Prometheus\Component\Demandas\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A versão do questionário, para o check-out da edição do rascunho (bloqueio de edição). As perguntas e a situação
 * só os casos de uso gravam.
 */
class VersaoTable extends Table
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_demandas_questionario_versao', 'id', $db, $dispatcher);
    }

    /**
     * Nada se grava pelo ciclo nativo: o rascunho muda pelos casos de uso.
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
