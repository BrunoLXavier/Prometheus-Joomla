<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Moeda;

use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Component\Configuracao\Administrator\View\FichaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da moeda (RD-15), com onde ela é usada.
 */
class HtmlView extends FichaDoCadastro
{
    protected const string FICHA         = 'moeda';
    protected const string CONTEXTO      = Contexto::CONFIGURACAO_MOEDA;
    protected const string TITULO_NOVO   = 'COM_PROMETHEUS_CONFIGURACAO_MOEDA_NOVA';
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_CONFIGURACAO_MOEDA_EDITAR';

    protected function usos(): array
    {
        return $this->perguntarUso(UsoDoValorEvent::MOEDA, (string) $this->item->codigo);
    }
}
