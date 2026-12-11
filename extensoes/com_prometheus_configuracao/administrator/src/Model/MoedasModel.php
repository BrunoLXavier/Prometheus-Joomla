<?php

namespace Prometheus\Component\Configuracao\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Component\Configuracao\Administrator\Extension\ColunaDoIdioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista das moedas (RD-15), com o nome no idioma de quem vê.
 */
class MoedasModel extends ListaDoCadastro
{
    protected const string TABELA = '#__prometheus_configuracao_moeda';

    protected const BUSCA = ['a.codigo', 'a.nome_pt_br', 'a.nome_en_us', 'a.nome_es_es'];

    protected const ORDENAVEIS = ['a.codigo', 'nome', 'a.simbolo', 'a.casas', 'a.situacao'];

    protected function ampliar(QueryInterface $consulta): void
    {
        $db = $this->getDatabase();

        $consulta->select($db->quoteName(['a.codigo', 'a.simbolo', 'a.casas']))
            ->select(ColunaDoIdioma::expressao('nome', 'a') . ' AS ' . $db->quoteName('nome'));
    }
}
