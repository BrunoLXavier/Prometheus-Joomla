<?php

namespace Prometheus\Component\Auditoria\Administrator\Dispatcher;

use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A Auditoria exige core.manage, como no núcleo, menos o detalhe de um evento, que o link da aba Histórico abre também
 * para quem só lê a ficha do registro. A visão do evento confere, pelo evento pedido, se quem pede o pode ver
 * (LeituraDoHistorico::permiteOEvento()).
 */
class Dispatcher extends ComponentDispatcher
{
    /** O Joomla deduziria com_auditoria do nome da classe. */
    protected $option = AuditoriaComponent::OPCAO;

    protected function checkAccess()
    {
        if ($this->ehODetalheDoEvento()) {
            return;
        }

        parent::checkAccess();
    }

    /**
     * O mesmo controlador que o dispatch() vai escolher: o de exibição, com a visão evento.
     */
    private function ehODetalheDoEvento(): bool
    {
        return $this->input->getCmd('controller', 'display') === 'display'
            && $this->input->getCmd('task', 'display') === 'display'
            && $this->input->getCmd('view', '') === 'evento';
    }
}
