<?php

namespace Prometheus\Component\Poc\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tabela do item. Só integridade técnica: regra de negócio fica no domínio.
 */
class ItemTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    /**
     * @param   DatabaseInterface         $db          Banco.
     * @param   DispatcherInterface|null  $dispatcher  Despachante de eventos.
     */
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        // checked_out aceita NULL, como nas tabelas do núcleo.
        $this->_supportNullValue = true;

        parent::__construct('#__prometheus_poc_itens', 'id', $db, $dispatcher);
    }

    /**
     * @param   bool  $updateNulls  Grava também os nulos.
     *
     * @return  bool
     */
    public function store($updateNulls = true)
    {
        $agora   = Factory::getDate()->toSql();
        $usuario = (int) $this->getCurrentUser()->id;

        if (!$this->id) {
            $this->created    = $agora;
            $this->created_by = $usuario;
        }

        $this->modified    = $agora;
        $this->modified_by = $usuario;

        return parent::store($updateNulls);
    }
}
