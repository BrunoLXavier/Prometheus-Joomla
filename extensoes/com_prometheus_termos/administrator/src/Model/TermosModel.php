<?php

namespace Prometheus\Component\Termos\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista do dicionário (RF-I18N-006): os termos ativos ou, pelo filtro, os inativos (RD-10), com os sinônimos proibidos
 * de todos os idiomas; a busca acha o termo em qualquer idioma, o código e o sinônimo.
 */
class TermosModel extends ModeloDeLista
{
    protected const string OPCAO = TermosComponent::OPCAO;

    private const ORDENAVEIS = ['a.termo_pt_br', 'a.codigo', 'sinonimos', 'a.situacao'];

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = self::ORDENAVEIS;
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? self::ORDENAVEIS[0], $direction ?? 'ASC');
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
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db       = $this->getDatabase();
        $situacao = (Situacao::tryFrom((string) $this->getState('filter.situacao')) ?? Situacao::Ativo)->value;
        $ordem    = (string) $this->getState('list.ordering');
        $ordem    = \in_array($ordem, self::ORDENAVEIS, true) ? $ordem : self::ORDENAVEIS[0];
        $direcao  = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $sinonimos = $db->createQuery()
            ->select('GROUP_CONCAT(' . $db->quoteName('s.sinonimo') . ' ORDER BY ' . $db->quoteName('s.id')
                . " SEPARATOR ', ')")
            ->from($db->quoteName('#__prometheus_termos_sinonimo_proibido', 's'))
            ->where($db->quoteName('s.termo_id') . ' = ' . $db->quoteName('a.id'));

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.codigo', 'a.termo_pt_br', 'a.origem', 'a.situacao']))
            ->select($db->quoteName(['a.checked_out', 'a.checked_out_time']))
            ->select('(' . $sinonimos . ') AS ' . $db->quoteName('sinonimos'))
            ->select($db->quoteName('u.name', 'editor'))
            ->from($db->quoteName('#__prometheus_termos_termo', 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out')
            )
            ->where($db->quoteName('a.situacao') . ' = :situacao')
            ->bind(':situacao', $situacao)
            ->order($db->quoteName($ordem) . ' ' . $direcao);

        $this->buscar($consulta);

        return $consulta;
    }

    private function buscar(QueryInterface $consulta): void
    {
        $busca = trim((string) $this->getState('filter.search'));

        if ($busca === '') {
            return;
        }

        $db     = $this->getDatabase();
        $termo  = '%' . $db->escape($busca, true) . '%';
        $partes = [];

        foreach (['a.codigo', 'a.termo_pt_br', 'a.termo_en_us', 'a.termo_es_es'] as $i => $coluna) {
            $partes[] = $db->quoteName($coluna) . ' LIKE :busca' . $i;
            $consulta->bind(':busca' . $i, $termo);
        }

        // O sinônimo se grava byte a byte (utf8mb4_bin); a busca não diferencia maiúsculas nem acentos.
        $partes[] = 'EXISTS (SELECT 1 FROM ' . $db->quoteName('#__prometheus_termos_sinonimo_proibido', 'b')
            . ' WHERE ' . $db->quoteName('b.termo_id') . ' = ' . $db->quoteName('a.id')
            . ' AND ' . $db->quoteName('b.sinonimo') . ' COLLATE utf8mb4_unicode_ci LIKE :buscas)';
        $consulta->bind(':buscas', $termo);
        $consulta->where('(' . implode(' OR ', $partes) . ')');
    }
}
