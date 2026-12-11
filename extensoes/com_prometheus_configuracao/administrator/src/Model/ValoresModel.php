<?php

namespace Prometheus\Component\Configuracao\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Prometheus\Component\Configuracao\Administrator\Extension\ColunaDoIdioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Valores de um domínio, na ordem dele, com o rótulo nos três idiomas (RF-ADM-003, RF-I18N-004).
 */
class ValoresModel extends ListaDoCadastro
{
    protected const string TABELA = '#__prometheus_configuracao_dominio_valor';

    protected const BUSCA = ['a.codigo', 'a.rotulo_pt_br', 'a.rotulo_en_us', 'a.rotulo_es_es'];

    protected const ORDENAVEIS = [
        'a.ordem', 'a.codigo', 'a.rotulo_pt_br', 'a.rotulo_en_us', 'a.rotulo_es_es', 'a.situacao',
    ];

    /**
     * O domínio da lista, para o título.
     */
    public function getDominio(): ?\stdClass
    {
        $db = $this->getDatabase();
        $id = (int) $this->getState('filter.dominio_id');

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['a.id', 'a.codigo', 'a.situacao']))
                ->select(ColunaDoIdioma::expressao('nome', 'a') . ' AS ' . $db->quoteName('nome'))
                ->from($db->quoteName('#__prometheus_configuracao_dominio', 'a'))
                ->where($db->quoteName('a.id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        $app = Factory::getApplication();

        // O domínio da lista fica na sessão; o valor novo leva o seu na URL (valor.add&dominio_id=).
        if ($app instanceof CMSWebApplicationInterface) {
            $dominio = $app->getUserStateFromRequest(self::OPCAO . '.valores.dominio_id', 'dominio_id', '0', 'int');
            $this->setState('filter.dominio_id', (int) $dominio);
        }

        parent::populateState($ordering, $direction);
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.dominio_id'));
    }

    protected function ampliar(QueryInterface $consulta): void
    {
        $db      = $this->getDatabase();
        $dominio = (int) $this->getState('filter.dominio_id');

        $consulta->select($db->quoteName([
                'a.codigo', 'a.rotulo_pt_br', 'a.rotulo_en_us', 'a.rotulo_es_es', 'a.ordem', 'a.protegido',
            ]))
            ->where($db->quoteName('a.dominio_id') . ' = :dominio')
            ->bind(':dominio', $dominio, ParameterType::INTEGER)
            // Desempate estável: o arrastar grava a posição de cada linha como ela aparece.
            ->order($db->quoteName('a.id') . ' ASC');
    }
}
