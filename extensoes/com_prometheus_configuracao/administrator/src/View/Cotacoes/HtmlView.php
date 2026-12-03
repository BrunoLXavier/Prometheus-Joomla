<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Cotacoes;

use Joomla\CMS\Helper\ContentHelper;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Configuracao\Administrator\View\ListaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Cotações salvas (RD-17), na aba Cotações de "Moedas e cotações". Quem tem só prometheus.cotacao_criar (Coordenação e
 * Financeiro) vê a lista e registra cotação nova; editar e a aba Moedas são de quem mantém o cadastro.
 */
class HtmlView extends ListaDoCadastro
{
    protected const string TITULO = 'COM_PROMETHEUS_CONFIGURACAO_MOEDAS_TITULO';
    protected const string LISTA  = 'cotacoes';
    protected const string FICHA  = 'cotacao';

    /**
     * Quem vê a aba Moedas (DisplayController: core.create).
     */
    public bool $mantemCadastro = false;

    /**
     * Quem abre a ficha das cotações já salvas.
     */
    public bool $podeEditar = false;

    /**
     * Código da moeda base, no cabeçalho do valor.
     */
    public string $base = '';

    protected function prepararDados(): void
    {
        $acoes = ContentHelper::getActions(ConfiguracaoComponent::OPCAO);

        $this->mantemCadastro = (bool) $acoes->get('core.create');
        $this->podeEditar     = (bool) $acoes->get('core.edit');
        $this->base           = $this->codigoDaMoedaBase();
    }

    /**
     * Sem a moeda base conhecida não há em que cotar (CotacaoController::allowAdd).
     */
    protected function podeCriar(): bool
    {
        return $this->base !== '' && (parent::podeCriar()
            || ContentHelper::getActions(ConfiguracaoComponent::OPCAO)->get('prometheus.cotacao_criar'));
    }
}
