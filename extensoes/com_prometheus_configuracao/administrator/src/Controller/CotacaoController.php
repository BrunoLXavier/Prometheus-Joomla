<?php

namespace Prometheus\Component\Configuracao\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Prometheus\Component\Configuracao\Administrator\Model\CotacaoModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da cotação: cria quem tem core.create ou prometheus.cotacao_criar (RD-17); editar exige core.edit. A cotação
 * é de uma moeda na moeda base: sem a base conhecida, não se cria; da própria base, também não.
 */
class CotacaoController extends FichaDoCadastro
{
    protected const string LISTA = 'cotacoes';

    /**
     * @param   array<string, mixed>  $data  Dados.
     *
     * @return  bool
     */
    protected function allowAdd($data = [])
    {
        $pode = parent::allowAdd($data)
            || $this->app->getIdentity()->authorise('prometheus.cotacao_criar', $this->option);

        if (!$pode) {
            return false;
        }

        /** @var CotacaoModel $modelo */
        $modelo = $this->getModel();
        $base   = $modelo->moedaBase();
        $moeda  = strtoupper((string) ($data['moeda'] ?? ''));
        $erro   = match (true) {
            $base === null   => 'COM_PROMETHEUS_CONFIGURACAO_ERRO_SEM_MOEDA_BASE',
            $moeda === $base => 'COM_PROMETHEUS_CONFIGURACAO_ERRO_COTACAO_DA_BASE',
            default          => null,
        };

        if ($erro !== null) {
            $this->app->enqueueMessage(Text::_($erro), 'error');
        }

        return $erro === null;
    }
}
