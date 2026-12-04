<?php

namespace Prometheus\Component\Empresas\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Contrato anterior (RF-ORG-004). A coluna gerada _ativo (1 no ativo, NULL no inativo) junta o índice único do número;
 * o sublinhado a deixa fora do que a Table grava, porque coluna gerada não aceita valor.
 */
class ContratoTable extends RegistroDasEmpresas
{
    private const OBSERVACOES = 2000;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_empresas_contrato_anterior', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        // O calendário pode mandar a hora junto; a coluna é só o dia.
        $this->data   = substr((string) $this->data, 0, 10);
        $this->numero = trim((string) $this->numero);
        $completo     = (int) $this->empresa_id > 0 && $this->numero !== '' && trim((string) $this->origem) !== ''
            && trim((string) $this->natureza) !== '';

        if (!$completo || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->data)) {
            return 'COM_PROMETHEUS_EMPRESAS_ERRO_CONTRATO_INCOMPLETO';
        }

        return mb_strlen((string) $this->observacoes) > self::OBSERVACOES
            ? 'COM_PROMETHEUS_EMPRESAS_ERRO_OBSERVACOES'
            : null;
    }
}
