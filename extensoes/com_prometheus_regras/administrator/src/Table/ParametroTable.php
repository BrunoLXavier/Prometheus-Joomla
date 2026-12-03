<?php

namespace Prometheus\Component\Regras\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Parâmetro de regra (RD-07): código estável, que o código do sistema lê, e a chave de idioma do nome. As vigências
 * ficam em #__prometheus_regras_vigencia e só mudam pelos casos de uso.
 */
class ParametroTable extends RegistroDasRegras
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_regras_parametro', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        $codigo = (bool) preg_match('/^[a-z][a-z0-9_.]{0,99}$/', (string) $this->codigo);

        return $codigo && trim((string) $this->nome) !== '' && trim((string) $this->tipo) !== ''
            ? null
            : 'COM_PROMETHEUS_REGRAS_ERRO_PARAMETRO';
    }
}
