<?php

namespace Prometheus\Component\Configuracao\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Component\Configuracao\Administrator\Extension\ColunaDoIdioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos domínios, com o nome no idioma de quem vê e quantos valores cada um tem (RF-ADM-003).
 */
class DominiosModel extends ListaDoCadastro
{
    protected const string TABELA = '#__prometheus_configuracao_dominio';

    protected const BUSCA = ['a.codigo', 'a.nome_pt_br', 'a.nome_en_us', 'a.nome_es_es', 'a.usado_em'];

    protected const ORDENAVEIS = ['nome', 'a.codigo', 'a.usado_em', 'valores', 'a.situacao'];

    protected function ampliar(QueryInterface $consulta): void
    {
        $db      = $this->getDatabase();
        $valores = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__prometheus_configuracao_dominio_valor', 'v'))
            ->where($db->quoteName('v.dominio_id') . ' = ' . $db->quoteName('a.id'));

        $consulta->select($db->quoteName(['a.codigo', 'a.usado_em', 'a.protegido']))
            ->select(ColunaDoIdioma::expressao('nome', 'a') . ' AS ' . $db->quoteName('nome'))
            ->select('(' . $valores . ') AS ' . $db->quoteName('valores'));
    }
}
