<?php

namespace Prometheus\Component\Configuracao\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;
use Prometheus\Biblioteca\Valor\Dinheiro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Moeda (RD-15): código ISO 4217 e casas decimais até a escala do Dinheiro.
 */
class MoedaTable extends CadastroTable
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_configuracao_moeda', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        $casas = filter_var($this->casas, FILTER_VALIDATE_INT);

        if (!preg_match('/^[A-Z]{3}$/', (string) $this->codigo) || trim((string) $this->nome_pt_br) === '') {
            return 'COM_PROMETHEUS_CONFIGURACAO_ERRO_CODIGO_DA_MOEDA';
        }

        return $casas === false || $casas < 0 || $casas > Dinheiro::ESCALA
            ? 'COM_PROMETHEUS_CONFIGURACAO_ERRO_CASAS'
            : null;
    }
}
