<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Moedas;

use Prometheus\Component\Configuracao\Administrator\View\ListaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista das moedas (RD-15), na aba Moedas de "Moedas e cotações".
 */
class HtmlView extends ListaDoCadastro
{
    protected const string TITULO = 'COM_PROMETHEUS_CONFIGURACAO_MOEDAS_TITULO';
    protected const string LISTA  = 'moedas';
    protected const string FICHA  = 'moeda';

    /**
     * Código da moeda base, que a lista marca e que não se inativa.
     */
    public string $base = '';

    protected function prepararDados(): void
    {
        $this->base = $this->codigoDaMoedaBase();
    }
}
