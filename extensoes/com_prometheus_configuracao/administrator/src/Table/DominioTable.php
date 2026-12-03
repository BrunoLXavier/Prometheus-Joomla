<?php

namespace Prometheus\Component\Configuracao\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Domínio de uma lista (RD-19).
 */
class DominioTable extends CadastroTable
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_configuracao_dominio', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        return CodigoEstavel::valido((string) $this->codigo) && trim((string) $this->nome_pt_br) !== ''
            ? null
            : 'COM_PROMETHEUS_CONFIGURACAO_ERRO_CODIGO';
    }
}
