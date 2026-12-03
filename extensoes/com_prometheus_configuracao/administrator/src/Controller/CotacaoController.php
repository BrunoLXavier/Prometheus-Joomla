<?php

namespace Prometheus\Component\Configuracao\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da cotação: cria quem tem core.create ou prometheus.cotacao_criar (RD-17); editar exige core.edit.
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
        return parent::allowAdd($data)
            || $this->app->getIdentity()->authorise('prometheus.cotacao_criar', $this->option);
    }
}
