<?php

namespace Prometheus\Component\Demandas\Administrator\Model;

use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista das versões do questionário (RF-DEM-008): número, perguntas, situação e publicação, com a busca pelo número.
 */
class VersoesModel extends ModeloDeLista
{
    protected const string OPCAO = DemandasComponent::OPCAO;

    /** Toda coluna da lista ordena (RI-06). */
    public const ORDENAVEIS = ['a.numero', 'perguntas', 'a.situacao', 'a.publicada'];

    private const SITUACOES = ['rascunho', 'publicada', 'arquivada'];

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = array_merge(self::ORDENAVEIS, ['situacao']);
    }

    /**
     * @param   string|null  $ordering   Coluna.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = 'a.numero', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId(
            $id . ':' . $this->getState('filter.situacao') . ':' . $this->getState('filter.search')
        );
    }

    /**
     * @return  \Joomla\Database\QueryInterface
     */
    protected function getListQuery()
    {
        $db       = $this->getDatabase();
        $ordem    = (string) $this->getState('list.ordering');
        $ordem    = \in_array($ordem, self::ORDENAVEIS, true) ? $ordem : 'a.numero';
        $direcao  = strtoupper((string) $this->getState('list.direction')) === 'ASC' ? 'ASC' : 'DESC';
        $situacao = (string) $this->getState('filter.situacao');
        $busca    = (int) preg_replace('/\D/', '', (string) $this->getState('filter.search'));
        $contagem = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__prometheus_demandas_pergunta', 'p'))
            ->where($db->quoteName('p.versao_id') . ' = ' . $db->quoteName('a.id'));

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.numero', 'a.situacao', 'a.publicada', 'a.checked_out']))
            ->select($db->quoteName('a.checked_out_time'))
            ->select('(' . $contagem . ') AS ' . $db->quoteName('perguntas'))
            ->select($db->quoteName('u.name', 'editor'))
            ->from($db->quoteName('#__prometheus_demandas_questionario_versao', 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out')
            )
            ->order($db->quoteName($ordem) . ' ' . $direcao);

        if (\in_array($situacao, self::SITUACOES, true)) {
            $consulta->where($db->quoteName('a.situacao') . ' = :situacao')->bind(':situacao', $situacao);
        }

        if ($busca > 0) {
            $consulta->where($db->quoteName('a.numero') . ' = :numero')
                ->bind(':numero', $busca, ParameterType::INTEGER);
        }

        return $consulta;
    }
}
