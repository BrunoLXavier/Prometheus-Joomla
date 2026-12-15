<?php

namespace Prometheus\Component\Empresas\Administrator\Model;

use Joomla\Database\QueryInterface;
use Prometheus\Biblioteca\Joomla\Campo\OrdemPorRotulo;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base das listas das Empresas: os ativos ou, pelo filtro, os inativos (RD-10), a busca, a ordenação
 * da barra do Atum e quem tem o registro aberto para edição.
 */
abstract class ListaDoCadastro extends ModeloDeLista
{
    protected const string OPCAO = EmpresasComponent::OPCAO;

    /**
     * Valor do filtro de situação que lista ativos e inativos.
     */
    protected const string TODOS = 'todos';

    /**
     * #__prometheus_empresas_<entidade>.
     */
    protected const string TABELA = '';

    /**
     * Colunas em que a busca procura.
     *
     * @var list<string>
     */
    protected const BUSCA = ['a.codigo'];

    /**
     * Colunas (ou apelidos) por que a lista se ordena; a primeira é a ordem padrão.
     *
     * @var list<string>
     */
    protected const ORDENAVEIS = ['a.codigo'];

    /**
     * Coluna de domínio => código do domínio: a lista ordena pelo rótulo exibido, não pelo código (M1).
     *
     * @var array<string, string>
     */
    protected const DOMINIOS = [];

    protected const string DIRECAO = 'ASC';

    /**
     * Filtros próprios da lista, que entram na chave do cache da consulta.
     *
     * @var list<string>
     */
    protected const FILTROS = [];

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = static::ORDENAVEIS;
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? static::ORDENAVEIS[0], $direction ?? static::DIRECAO);
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId(
            $id . ':' . $this->getState('filter.situacao') . ':' . $this->getState('filter.search') . ':'
            . implode(':', array_map(fn (string $f) => (string) $this->getState('filter.' . $f), static::FILTROS))
        );
    }

    /**
     * @return  QueryInterface
     */
    protected function getListQuery()
    {
        $db       = $this->getDatabase();
        $filtro   = (string) $this->getState('filter.situacao');
        $situacao = (Situacao::tryFrom($filtro) ?? Situacao::Ativo)->value;
        $ordem    = (string) $this->getState('list.ordering');
        $ordem    = \in_array($ordem, static::ORDENAVEIS, true) ? $ordem : static::ORDENAVEIS[0];
        $direcao  = strtoupper((string) $this->getState('list.direction', static::DIRECAO)) === 'DESC' ? 'DESC' : 'ASC';

        $consulta = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.situacao', 'a.checked_out', 'a.checked_out_time']))
            ->select($db->quoteName('u.name', 'editor'))
            ->from($db->quoteName(static::TABELA, 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out')
            )
            ->order($this->expressaoDaOrdem($ordem) . ' ' . $direcao);

        if ($filtro !== static::TODOS) {
            $consulta->where($db->quoteName('a.situacao') . ' = :situacao')->bind(':situacao', $situacao);
        }

        $this->buscar($consulta);
        $this->ampliar($consulta);

        return $consulta;
    }

    private function expressaoDaOrdem(string $ordem): string
    {
        $dominio = static::DOMINIOS[$ordem] ?? null;

        return $dominio === null
            ? $this->getDatabase()->quoteName($ordem)
            : OrdemPorRotulo::expressao($ordem, $dominio);
    }

    /**
     * Colunas, junções e filtros próprios da lista.
     */
    abstract protected function ampliar(QueryInterface $consulta): void;

    private function buscar(QueryInterface $consulta): void
    {
        $busca = trim((string) $this->getState('filter.search'));

        if ($busca === '') {
            return;
        }

        $db     = $this->getDatabase();
        $termo  = '%' . $db->escape($busca, true) . '%';
        $partes = [];

        foreach (static::BUSCA as $i => $coluna) {
            $partes[] = $db->quoteName($coluna) . ' LIKE :busca' . $i;
            $consulta->bind(':busca' . $i, $termo);
        }

        $consulta->where('(' . implode(' OR ', $partes) . ')');
    }
}
