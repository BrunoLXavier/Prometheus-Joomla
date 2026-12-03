<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Valor;

use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Configuracao\Administrator\View\FichaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do valor de um domínio, com onde ele é usado.
 */
class HtmlView extends FichaDoCadastro
{
    protected const string FICHA         = 'valor';
    protected const string CONTEXTO      = Contexto::CONFIGURACAO_VALOR;
    protected const string TITULO_NOVO   = 'COM_PROMETHEUS_CONFIGURACAO_VALOR_NOVO';
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_CONFIGURACAO_VALOR_EDITAR';

    protected function usos(): array
    {
        return $this->perguntarUso((string) $this->item->dominio_codigo, (string) $this->item->codigo);
    }
}
