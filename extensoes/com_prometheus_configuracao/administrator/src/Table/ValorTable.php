<?php

namespace Prometheus\Component\Configuracao\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Valor de um domínio (RD-19): o código é único dentro do domínio.
 */
class ValorTable extends CadastroTable
{
    protected const UNICAS = ['dominio_id', 'codigo'];

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_configuracao_dominio_valor', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        if ((int) $this->dominio_id <= 0) {
            return 'COM_PROMETHEUS_CONFIGURACAO_ERRO_SEM_DOMINIO';
        }

        return CodigoEstavel::validoParaValor((string) $this->codigo) && trim((string) $this->rotulo_pt_br) !== ''
            ? null
            : 'COM_PROMETHEUS_CONFIGURACAO_ERRO_CODIGO_DO_VALOR';
    }
}
