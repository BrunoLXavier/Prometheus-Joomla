<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Cotacao;

use Joomla\CMS\Helper\ContentHelper;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Configuracao\Administrator\View\FichaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da cotação salva (RD-17).
 */
class HtmlView extends FichaDoCadastro
{
    protected const string FICHA         = 'cotacao';
    protected const string CONTEXTO      = Contexto::CONFIGURACAO_COTACAO;
    protected const string TITULO_NOVO   = 'COM_PROMETHEUS_CONFIGURACAO_COTACAO_NOVA';
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_CONFIGURACAO_COTACAO_EDITAR';

    /**
     * Cotação nova: também quem tem prometheus.cotacao_criar (CotacaoController::allowAdd).
     */
    protected function podeGravar(bool $novo): bool
    {
        $acoes = ContentHelper::getActions(ConfiguracaoComponent::OPCAO);

        return parent::podeGravar($novo) || ($novo && $acoes->get('prometheus.cotacao_criar'));
    }
}
